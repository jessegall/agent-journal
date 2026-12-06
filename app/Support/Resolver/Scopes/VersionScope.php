<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\Contracts\VersionedSubject;
use App\Support\Resolver\ResolverContext;

/**
 * Keeps the records of the version its source gives, such as the version an event carries.
 */
final readonly class VersionScope implements SourcedScope
{
    public function __construct(public ScopeSource $source) {}

    public function subjectContract(): string
    {
        return VersionedSubject::class;
    }

    public function acceptsSourceOf(string $model): bool
    {
        return false;
    }

    public function restrict(JournalBuilder $query, string $subject, ResolverContext $context): void
    {
        $version = SourceValues::numberOf($this->source, $context);

        /**
         * @var class-string<VersionedSubject> $subject the catalogue has checked it implements the contract
         */
        $subject::restrictToVersion($query, $version);
    }
}
