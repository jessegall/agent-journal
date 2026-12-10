<?php

declare(strict_types=1);

namespace Domain\Documents\Models;

use Domain\Documents\Exceptions\ReportMissing;
use App\Actors\ActorReference;
use App\Actors\Concerns\HasCreator;
use App\Actors\Contracts\Actor;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\Attributes\ResolverNarrowing;
use App\Models\Support\Concerns\FindsChangedRecords;
use App\Models\Support\Concerns\HasNumber;
use App\Models\Support\Contracts\EventSource;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Models\Support\Project\ProjectMembership;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Models\Project;
use App\Records\Contracts\Commentable;
use App\Records\Contracts\Numbered;
use App\Records\Contracts\Shareable;
use App\Records\Models\NumberGroup;
use App\Records\Reads\Contracts\TextContent;
use App\Records\RecordMetadata;
use App\Support\Concerns\OrdersById;
use App\Support\IdList;
use App\Support\MarkdownText;
use App\Support\ShareRecordCard;
use App\Support\Text\Dtos\TextVersion;
use Carbon\CarbonImmutable;
use Closure;
use Domain\Documents\Data\DockSuggestion;
use Domain\Documents\Data\PublicationCard;
use Domain\Documents\Data\ReportView;
use Domain\Documents\Enums\AttentionStatus;
use Domain\Documents\Events\ReportFiled;
use Domain\Documents\Exceptions\RecordImmutable;
use Domain\Documents\Models\Concerns\Api\ReportRelationApi;
use Domain\Documents\Models\Concerns\CreatedWithAttention;
use Domain\Documents\Models\Concerns\HasPublicationText;
use Domain\Documents\Models\Concerns\MeasuresBody;
use Domain\Documents\Models\Concerns\SearchesText;
use Domain\Documents\Models\Concerns\Settles;
use Domain\Documents\Models\Concerns\SharedWithComments;
use Domain\Documents\Policies\ReportPolicy;
use Domain\Documents\Resources\ReportResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $number_group_id
 * @property int $number
 * @property string $project_id
 * @property string $title
 * @property string $abstract
 * @property string $body
 * @property string $creator_type
 * @property string $creator_id
 * @property CarbonImmutable $filed_at
 * @property AttentionStatus $attention
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read PublicationCard $card
 * @property-read ActorReference $creator
 * @property-read DockSuggestion $dock_card
 * @property-read RecordSettlement|null $lastSettlement
 * @property-read NumberGroup $numberGroup
 * @property-read Project $project
 * @property-read PublicationText $publication_text
 * @property-read RecordMetadata $record_metadata
 * @property-read Collection<int, RecordSettlement> $settlements
 * @property-read int|null $settlements_count
 * @property-read ShareRecordCard $share_card
 * @property-read ReportView $view
 *
 * @mixin \Eloquent
 */
#[UsePolicy(ReportPolicy::class)]
final class Report extends JournalModel implements
    Commentable,
    EventSource,
    Numbered,
    ProjectOwned,
    RootModel,
    Shareable,
    TextContent
{
    use CreatedWithAttention;
    use FindsChangedRecords;
    use HasCreator;
    use HasNumber;
    use HasPublicationText;
    use Linkable;
    use MeasuresBody;
    use OrdersById;
    use ProjectMembership;
    use ReportRelationApi;
    use SearchesText;
    use Settles;
    use SharedWithComments;

    protected $attributes = ['attention' => 'active'];

    protected function casts(): array
    {
        return [
            'attention' => AttentionStatus::class,
            'filed_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        self::updating(fn (self $report) => $report->assertOnlyAttentionEdited());
    }

    // ----------[ Constructors ]----------

    /**
     * A new report of the project, filed now with the given text.
     */
    public static function create(
        string $title,
        string $abstract,
        MarkdownText $body,
        Actor $author,
        ProjectOwner $owner,
    ): self {
        $report = new self();
        $report->setPublication($title, $abstract, $body, $author, $owner);

        $report->saveAndAssert();
        $report->raise(new ReportFiled($report->id, $report->number, ActorReference::of($author)));

        return $report;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ReportResource
    {
        return ReportResource::from($this);
    }

    /**
     * The report as a search found it: its card with an excerpt around the words.
     */
    public function searchResult(string $words): PublicationCard
    {
        return PublicationCard::from([
            ...$this->card->all(),
            'excerpt' => $this->excerptFor($words),
            'foundIn' => 'report',
        ]);
    }

    /**
     * A report's text, filed once: version 1 is its only version.
     */
    public function textVersion(string|null $version = null): TextVersion
    {
        return TextVersion::ofOnlyMarkdown($version, 'Report', $this->body);
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<PublicationCard, never>
     */
    protected function card(): Attribute
    {
        return Accessor::get(fn () => PublicationCard::ofReport($this));
    }

    /**
     * @return Attribute<DockSuggestion, never>
     */
    protected function dockCard(): Attribute
    {
        return Accessor::get(fn () => DockSuggestion::ofReport($this));
    }

    /**
     * @return Attribute<ReportView, never>
     */
    protected function view(): Attribute
    {
        return Accessor::get(fn () => ReportView::ofReport($this));
    }

    /**
     * The report's safe card for a share; a filed report never changes, so its published version is always 1.
     *
     * @return Attribute<ShareRecordCard, never>
     */
    protected function shareCard(): Attribute
    {
        return Accessor::get(fn () => new ShareRecordCard($this->shareIdentity(), $this->title, '1'));
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses an edit of anything but a report's attention: what a report found stays as it was written.
     *
     * @throws RecordImmutable
     */
    private function assertOnlyAttentionEdited(): void
    {
        if ($this->hasChangesBeyondAttention()) {
            throw RecordImmutable::for('report');
        }
    }

    // ----------[ Internals ]----------

    private function setPublication(
        string $title,
        string $abstract,
        MarkdownText $body,
        Actor $author,
        ProjectOwner $owner,
    ): void {
        $this->project_id = $owner->projectId();
        $this->title = trim($title);
        $this->abstract = trim($abstract);
        $this->body = $body->text;
        $this->creator_type = $author->actorType();
        $this->creator_id = $author->actorId();
        $this->filed_at = CarbonImmutable::now();
    }

    /**
     * Whether the report was filed, so it may be shared.
     */
    public function isFiled(): bool
    {
        return $this->filed_at !== null;
    }

    /**
     * The refusal of a reference no record of this type has: by its number, or by its id.
     */
    public static function missingWithReference(int|string $reference): ReportMissing
    {
        if (is_int($reference)) {
            return ReportMissing::numbered($reference);
        }

        return ReportMissing::identified($reference);
    }

    // ----------[ Scopes ]----------

    /**
     * The filed reports among the ids, with only the columns a share card shows.
     *
     * @param  Builder<self>  $query
     * @param  string|list<string>  ...$ids
     */
    #[Scope, ResolverNarrowing]
    protected function filedShareCards(Builder $query, array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        $query->sharedPublished()->whereKey($flatIds)->select(['id', 'number', 'title', 'filed_at']);
    }

    /**
     * The reports shared with the caller that still want attention.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function openForCaller(Builder $query): void
    {
        $query->sharedPublished()->inAttention(AttentionStatus::Active);
    }

    /**
     * The published reports as library entries: their type, id, no revision, attention and creation.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function asLibraryEntries(Builder $query): void
    {
        $query->sharedPublished()
            ->selectValue(LibraryEntry::REPORT, 'type')
            ->addSelect('id')
            ->selectValue(null, 'revision_id')
            ->addSelect(['attention', 'created_at']);
    }

    /**
     * The ids of the reports whose text holds the words.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function idsMatching(Builder $query, string $words): void
    {
        $query->matchingText($words)->select('id');
    }

    /**
     * Every report: reports are published to every signed-in actor.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function sharedPublished(Builder $query): void
    {
        $query->whereNotNull('filed_at');
    }

    /**
     * The rows of any of the given numbers.
     *
     * @param  Builder<self>  $query
     * @param  array<array-key, int>|Builder<covariant Model>|Closure  $numbers
     */
    #[Scope, ResolverNarrowing]
    protected function withAnyNumber(Builder $query, array|Builder|Closure $numbers): void
    {
        $query->whereIn('number', $numbers);
    }

    /**
     * The number group the record belongs to.
     *
     * @return BelongsTo<NumberGroup, $this>
     */
    public function numberGroup(): BelongsTo
    {
        return $this->belongsTo(NumberGroup::class, 'number_group_id');
    }

    private function hasChangesBeyondAttention(): bool
    {
        return array_diff(array_keys($this->getDirty()), ['attention', 'updated_at']) !== [];
    }
}
