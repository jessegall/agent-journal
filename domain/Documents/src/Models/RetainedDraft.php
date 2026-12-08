<?php

declare(strict_types=1);

namespace Domain\Documents\Models;

use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use App\Support\MarkdownText;
use Carbon\CarbonImmutable;
use Domain\Documents\Dtos\DraftBase;
use Domain\Documents\Dtos\RetainedDraftView;
use Domain\Documents\Events\DraftKept;
use Domain\Documents\Exceptions\RecordImmutable;
use Domain\Documents\Models\Concerns\HasPublicationText;
use Domain\Documents\Policies\RetainedDraftPolicy;
use Domain\Documents\Resources\RetainedDraftResource;
use Domain\Documents\Support\DraftText;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $document_id
 * @property int $base_revision_number
 * @property string $title
 * @property string $abstract
 * @property string $body
 * @property string $reason
 * @property string $author_type
 * @property string $author_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Document $document
 * @property-read DraftBase $draft_base
 * @property-read PublicationText $publication_text
 * @property-read RecordMetadata $record_metadata
 * @property-read RetainedDraftView $view
 * @property-read DraftText $working_text
 *
 * @mixin \Eloquent
 */
#[UsePolicy(RetainedDraftPolicy::class)]
final class RetainedDraft extends JournalModel implements RootModel
{
    use HasPublicationText;
    use Linkable;

    public const string DRAFT_SCOPE = 'private_draft';

    protected function casts(): array
    {
        return [];
    }

    protected static function booted(): void
    {
        self::updating(fn (self $draft) => $draft->assertUnedited());
    }

    // ----------[ Constructors ]----------

    public static function create(DocumentDraft $draft, string $reason): self
    {
        $kept = new self();
        $kept->setDraft($draft, $reason);

        $kept->saveAndAssert();
        $kept->raise(new DraftKept($draft->id, $kept->document_id, $kept->id));

        return $kept;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): RetainedDraftResource
    {
        return RetainedDraftResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<RetainedDraftView, never>
     */
    protected function view(): Attribute
    {
        return Accessor::get(fn () => new RetainedDraftView(
            $this->id,
            $this->document_id,
            $this->base_revision_number,
            $this->body,
            $this->reason,
        ));
    }

    /**
     * @return Attribute<DraftText, never>
     */
    protected function workingText(): Attribute
    {
        return Accessor::get(
            fn () => new DraftText($this->title, $this->abstract, MarkdownText::workingBody($this->body)),
        );
    }

    /** @return Attribute<DraftBase, never> */
    protected function draftBase(): Attribute
    {
        return Accessor::get(fn () => new DraftBase(
            $this->document_id,
            $this->base_revision_number,
        ));
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses every edit: a retained draft stays as it was written.
     *
     * @throws RecordImmutable
     */
    private function assertUnedited(): never
    {
        throw RecordImmutable::for('retained draft');
    }

    // ----------[ Internals ]----------

    private function setDraft(DocumentDraft $draft, string $reason): void
    {
        $this->document_id = $draft->document_id;
        $this->base_revision_number = $draft->base_revision_number;
        $this->title = $draft->title;
        $this->abstract = $draft->abstract;
        $this->body = $draft->body;
        $this->reason = $reason;
        $this->author_type = $draft->author_type;
        $this->author_id = $draft->author_id;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forRecovery(Builder $query): void
    {
        $query->withoutGlobalScope(self::DRAFT_SCOPE);
    }

    /**
     * The document the record belongs to.
     *
     * @return BelongsTo<Document, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
    }
}
