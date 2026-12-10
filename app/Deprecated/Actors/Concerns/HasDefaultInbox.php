<?php

declare(strict_types=1);

namespace App\Deprecated\Actors\Concerns;

use App\Deprecated\Actors\Contracts\DefaultInboxHolder;
use App\Messages\Exceptions\InboxUnavailable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * An actor model's default inbox, kept in its own default_inbox_id column.
 *
 * @property string|null $default_inbox_id
 *
 * @phpstan-require-implements DefaultInboxHolder
 *
 * @deprecated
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

    public static function findLockedHolder(string $id): static
    {
        return static::locked()->findOrFail($id);
    }

    public function hasDefaultInbox(): bool
    {
        return $this->default_inbox_id !== null;
    }

    /**
     * Names the plain inbox on this locked actor row.
     */
    public function nameDefaultInbox(string $inboxId): void
    {
        $this->default_inbox_id = $inboxId;
        $this->save();
    }

    /**
     * Takes the saved inbox into this already loaded model.
     */
    public function rememberDefaultInbox(string $inboxId): void
    {
        $this->default_inbox_id = $inboxId;
        $this->syncOriginalAttribute('default_inbox_id');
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

    /**
     * The inbox ids named by actors on this query.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function defaultInboxIds(Builder $query): void
    {
        $query->whereNotNull('default_inbox_id')->select('default_inbox_id');
    }
}
