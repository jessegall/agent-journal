<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Resolver\Scopes\Contracts\Scope;
use App\Support\Resolver\Scopes\Subjects\TypedSubject;
use BackedEnum;

/**
 * Keeps the records of this type, an enum the subject names as its types.
 */
final readonly class TypeScope implements Scope
{
    public function __construct(public BackedEnum $type) {}

    public function subjectContract(): string
    {
        return TypedSubject::class;
    }
}
