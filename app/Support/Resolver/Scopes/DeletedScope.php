<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Resolver\Scopes\Contracts\Scope;
use App\Support\Resolver\Scopes\Subjects\DeletableSubject;

/**
 * Keeps the deleted records, or the records not deleted.
 */
final readonly class DeletedScope implements Scope
{
    public function __construct(public bool $isDeleted) {}

    public function subjectContract(): string
    {
        return DeletableSubject::class;
    }
}
