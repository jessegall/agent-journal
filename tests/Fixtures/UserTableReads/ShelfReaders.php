<?php

declare(strict_types=1);

namespace Tests\Fixtures\UserTableReads;

use App\Engine\Actors\Contracts\UserReader;
use App\Models\User;

final readonly class ShelfReaders
{
    public function __construct(private UserReader $users) {}

    public function fromTheTable(): int
    {
        return User::query()->count();
    }

    public function fromTheEngine(): int
    {
        return count($this->users->all());
    }
}
