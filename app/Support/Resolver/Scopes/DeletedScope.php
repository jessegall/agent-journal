<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Resolver\Contracts\DeletableSubject;
use App\Support\Resolver\Contracts\Scope;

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
