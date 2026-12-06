<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Resolver\Scopes\Contracts\ScopeSource;
use App\Support\Resolver\Scopes\Contracts\SourcedScope;
use App\Support\Resolver\Scopes\Subjects\VersionedSubject;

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
}
