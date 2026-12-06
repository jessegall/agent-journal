<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\DeletableSubject;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\ResolverContext;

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

    public function restrict(JournalBuilder $query, string $subject, ResolverContext $context): void
    {
        /**
         * @var class-string<DeletableSubject> $subject the catalogue has checked it implements the contract
         */
        $subject::restrictToDeletion($query, $this->isDeleted);
    }
}
