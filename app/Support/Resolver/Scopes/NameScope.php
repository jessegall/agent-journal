<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Resolver\Scopes\Contracts\Scope;
use App\Support\Resolver\Scopes\Subjects\NamedSubject;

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
}
