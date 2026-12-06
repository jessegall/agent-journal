<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Resolver\Scopes\Contracts\Scope;
use App\Support\Resolver\Scopes\Contracts\ScopeSource;
use App\Support\Resolver\Scopes\Subjects\ProjectSubject;

/**
 * Keeps the records of the project its source gives, or of Global when it gives Global.
 */
readonly class ProjectScope implements Scope
{
    public function __construct(public ScopeSource $source) {}

    public function subjectContract(): string
    {
        return ProjectSubject::class;
    }
}
