<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Resolver\Scopes\Contracts\Scope;
use App\Support\Resolver\Scopes\Subjects\StatusSubject;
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
}
