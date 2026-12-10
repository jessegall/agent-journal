<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Dtos;

use App\Deprecated\Access\Contracts\Events\FactOrigin;
use Spatie\LaravelData\Dto;

/**
 * A fact given by a declared command rule, at the revision that was in force.
 *
 * @deprecated
 */
final class RuleOrigin extends Dto implements FactOrigin
{
    public function __construct(public readonly string $rule, public readonly int $revision) {}

    public function reference(): string
    {
        return "rule:{$this->rule}@{$this->revision}";
    }
}
