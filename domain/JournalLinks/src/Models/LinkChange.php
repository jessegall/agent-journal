<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Models;

use App\Engine\Domains\ChildModel;
use Domain\JournalLinks\Dto\NewLinkChange;
use Domain\JournalLinks\Enums\LinkChangeKind;
use Domain\JournalLinks\Models\Concerns\Api\LinkChangeRelationApi;
use Domain\JournalLinks\Models\Concerns\Api\LinkChangeRootApi;
use Domain\JournalLinks\Resources\LinkChangeResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * Something that changed here and waits until the other journal has it. It holds no words: those are read when it is sent.
 *
 * @property-read mixed $kind
 * @property-read JournalLink $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> sameAs(\Domain\JournalLinks\Dto\NewLinkChange $new)
 * @method static \App\Engine\Domains\ModelQuery<static> upTo(int $number)
 *
 * @mixin \Eloquent
 */
#[Table('link_changes')]
final class LinkChange extends ChildModel
{
    use LinkChangeRelationApi;
    use LinkChangeRootApi;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'kind' => LinkChangeKind::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its link, with the next number of it.
     */
    public static function create(JournalLink $link, NewLinkChange $new): self
    {
        $change = new self();

        $change->setJournalLink($link);
        $change->fillFromData($new);

        $change->number = $link->last_number;

        $change->save();

        return $change;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<JournalLink, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(JournalLink::class, 'journal_link_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): LinkChangeResource
    {
        return LinkChangeResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the same change as this one.
     *
     * @param  Builder<self>  $query
     * @param  NewLinkChange  $new
     */
    #[Scope]
    protected function sameAs(Builder $query, NewLinkChange $new): void
    {
        $query->where([
            'kind' => $new->kind,
            'message_id' => $new->messageId,
            'revision' => $new->revision,
        ]);
    }

    /**
     * Limits the query to the changes up to the number.
     *
     * @param  Builder<self>  $query
     * @param  int  $number
     */
    #[Scope]
    protected function upTo(Builder $query, int $number): void
    {
        $query->where('number', '<=', $number);
    }
}
