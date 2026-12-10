<?php

declare(strict_types=1);

namespace Tests\Fixtures\PolicyAccess;

use Illuminate\Contracts\Auth\Access\Gate;
use App\Agents\Enums\AccessType as Access;

final readonly class AccessQuestion
{
    /** @param list<Access> $allowed */
    public function validations(array $allowed): bool
    {
        return in_array(Access::Update, $allowed, true);
    }

    /** @param list<Access> $allowed */
    public function hasNamedAccess(array $allowed): bool
    {
        return \in_array(haystack: $allowed, needle: Access::Update, strict: true);
    }

    public function canRead(Gate $gate, object $record): bool
    {
        return $gate->allows(Access::View->ability(), $record);
    }

    /** @param list<Access> $allowed */
    public function includes(Access $access, array $allowed): bool
    {
        return in_array($access, $allowed, true);
    }

    /** @param list<class-string> $types */
    public function hasAccessType(array $types): bool
    {
        return in_array(Access::class, $types, true);
    }

}

