<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\NamedSubject;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\ResolverContext;

/**
 * Keeps the records with exactly this name, such as the user named jesse.
 */
final readonly class NameScope implements Scope
{
    public function __construct(public string $name) {}

    public function subjectContract(): string
    {
        return NamedSubject::class;
    }

    public function restrict(JournalBuilder $query, string $subject, ResolverContext $context): void
    {
        /**
         * @var class-string<NamedSubject> $subject the catalogue has checked it implements the contract
         */
        $subject::restrictToName($query, $this->name);
    }
}
