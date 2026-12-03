<?php

declare(strict_types=1);

namespace App\Processes\Dtos;

use App\Access\Contracts\Events\FactOrigin;
use Spatie\LaravelData\Dto;

/**
 * A fact given by a declared command rule, at the revision that was in force.
 */
final class RuleOrigin extends Dto implements FactOrigin
{
    public function __construct(public readonly string $rule, public readonly int $revision) {}

    public function reference(): string
    {
        return "rule:{$this->rule}@{$this->revision}";
    }
}
