<?php

declare(strict_types=1);

namespace App\Profiles\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Profiles\Dtos\DraftReplacement;
use App\Profiles\Resources\ProfileDraftEditResource;
use App\Records\Contracts\ReadableModel;
use App\Records\Dtos\ReadOrder;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\JournalModel;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;

/**
 * @property string $id
 * @property string $draft_id
 * @property int $version
 * @property int $byte_start
 * @property string $before
 * @property string $after
 * @property string $author_type
 * @property string $author_id
 * @property-read DraftReplacement $replacement
 */
final class ProfileDraftEdit extends JournalModel implements ReadableModel
{
    use BoundedReads;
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

    // ----------[ Transformers ]----------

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

    // ----------[ Queries ]----------

    /**
     * @return Collection<int, self>
     */
    public static function findAfter(ProfileDraft $draft, int $version, int $limit): Collection
    {
        return self::query()->afterVersion($draft, $version)->limit($limit)->get();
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
     * Edits have no timestamps, so they are read in the order of their keys.
     */
    public function defaultReadOrder(): ReadOrder
    {
        return ReadOrder::by([], $this->getKeyName());
    }
}
