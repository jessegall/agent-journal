<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Models\User;
use Override;

/**
 * The users as the journal stores them.
 */
final readonly class UserReader implements Contracts\UserReader
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function all(): array
    {
        return User::query()->orderBy('name')->orderBy('id')->get()->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function among(array $actorIds): array
    {
        return User::query()->findMany($actorIds)->values()->all();
    }
}
