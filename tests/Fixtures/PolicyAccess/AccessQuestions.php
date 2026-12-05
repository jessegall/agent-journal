<?php

declare(strict_types=1);

namespace Tests\Fixtures\PolicyAccess;

use App\Access\Contracts\CurrentAuthorizer;
use App\Agents\Enums\AccessType as Access;

final readonly class AccessQuestions
{
    /** @param list<Access> $allowed */
    public function checks(array $allowed): bool
    {
        return in_array(Access::Edit, $allowed, true);
    }

    /** @param list<Access> $allowed */
    public function hasNamedAccess(array $allowed): bool
    {
        return \in_array(haystack: $allowed, needle: Access::Edit, strict: true);
    }

    public function canRead(CurrentAuthorizer $authorizer, object $record): bool
    {
        return $authorizer->isAuthorized($record, Access::Read);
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

