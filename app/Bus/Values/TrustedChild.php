<?php

declare(strict_types=1);

namespace App\Bus\Values;

use App\Accounts\Enums\CommandEntry;

/**
 * The entry a child command of an audited producer runs from as the journal itself, and why.
 */
final readonly class TrustedChild
{
    public function __construct(public CommandEntry $entry, public string $reason) {}
}
