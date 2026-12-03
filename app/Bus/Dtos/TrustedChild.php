<?php

declare(strict_types=1);

namespace App\Bus\Dtos;

use App\Bus\Enums\CommandEntry;
use Spatie\LaravelData\Dto;

/**
 * The entry a child command of an audited producer runs from as the journal itself, and why.
 */
final class TrustedChild extends Dto
{
    public function __construct(public readonly CommandEntry $entry, public readonly string $reason) {}
}
