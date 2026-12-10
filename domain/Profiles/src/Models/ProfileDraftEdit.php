<?php

declare(strict_types=1);

namespace Domain\Profiles\Models;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use Domain\Profiles\Dtos\DraftReplacement;
use Domain\Profiles\Resources\ProfileDraftEditResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $draft_id
 * @property int $version
 * @property int $byte_start
 * @property string $before
 * @property string $after
 * @property string $author_type
 * @property string $author_id
 * @property-read ProfileDraft $draft
 * @property-read RecordMetadata $record_metadata
 * @property-read DraftReplacement $replacement
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ProfileDraftEdit extends JournalModel
{
    use Linkable;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'byte_start' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    public static function create(ProfileDraft $draft, DraftReplacement $change, ActorReference $author): self
    {
        $edit = new self();
        $edit->setChange($draft, $change, $author);
        $edit->saveAndAssert();

        return $edit;
    }

    // ----------[ Getters ]----------

    public function asResource(): ProfileDraftEditResource
    {
        return ProfileDraftEditResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<DraftReplacement, never>
     */
    protected function replacement(): Attribute
    {
        return Accessor::get(fn () => new DraftReplacement(
            $this->version - 1,
            $this->byte_start,
            $this->before,
            $this->after,
        ));
    }

    // ----------[ Internals ]----------

    private function setChange(ProfileDraft $draft, DraftReplacement $change, ActorReference $author): void
    {
        $this->draft_id = $draft->id;
        $this->version = $draft->working_version;
        $this->byte_start = $change->start;
        $this->before = $change->before;
        $this->after = $change->after;
        $this->author_type = $author->type;
        $this->author_id = $author->id;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function afterVersion(Builder $query, ProfileDraft $draft, int $version): void
    {
        $query->where('draft_id', $draft->id)->where('version', '>', $version)->orderBy('version');
    }

    /**
     * The draft the record belongs to.
     *
     * @return BelongsTo<ProfileDraft, $this>
     */
    public function draft(): BelongsTo
    {
        return $this->belongsTo(ProfileDraft::class, 'draft_id');
    }
}
