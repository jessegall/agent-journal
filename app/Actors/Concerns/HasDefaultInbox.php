<?php

declare(strict_types=1);

namespace App\Actors\Concerns;

use App\Messages\Exceptions\InboxUnavailable;
use Closure;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * An actor model's default inbox, kept in its own default_inbox_id column.
 *
 * @phpstan-require-implements \App\Actors\Contracts\DefaultInboxHolder
 *
 * @property string|null $default_inbox_id
 */
trait HasDefaultInbox
{
    public static function findHolder(string $id): static
    {
        return static::query()->findOrFail($id);
    }

    public function defaultInboxId(): string
    {
        if ($this->default_inbox_id === null) {
            throw InboxUnavailable::forActor((string) $this->getKey());
        }

        return $this->default_inbox_id;
    }

    /** Opens and names the default inbox while holding the actor row lock. */
    public function giveDefaultInbox(Closure $open): void
    {
        $locked = static::query()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();

        if ($locked->default_inbox_id === null) {
            $locked->nameDefaultInbox($open());
        }

        $this->default_inbox_id = $locked->default_inbox_id;
        $this->syncOriginalAttribute('default_inbox_id');
    }

    /** Sets the default inbox on this locked actor row. */
    protected function nameDefaultInbox(string $inboxId): void
    {
        $this->default_inbox_id = $inboxId;
        $this->save();
    }

    /**
     * The actor that names this inbox as its default.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function holdingDefaultInbox(Builder $query, string $inboxId): void
    {
        $query->where('default_inbox_id', $inboxId);
    }
}
