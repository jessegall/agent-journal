<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\Contracts\StatusSubject;
use App\Support\Resolver\ResolverContext;
use BackedEnum;

/**
 * Keeps the records with this status, an enum the subject names as its statuses.
 */
final readonly class StatusScope implements Scope
{
    public function __construct(public BackedEnum $status) {}

    public function subjectContract(): string
    {
        return StatusSubject::class;
    }

    public function restrict(JournalBuilder $query, string $subject, ResolverContext $context): void
    {
        /**
         * @var class-string<StatusSubject> $subject the catalogue has checked it implements the contract
         */
        $subject::restrictToStatus($query, $this->status);
    }
}
