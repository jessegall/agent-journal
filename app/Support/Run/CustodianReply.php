<?php

declare(strict_types=1);

namespace App\Support\Run;

use Spatie\LaravelData\Data;

/**
 * One line the host's run custodian answers: the run's state, what it printed and its exit once it ended, or a refusal.
 */
final class CustodianReply extends Data
{
    public function __construct(
        public readonly string $output = '',
        public readonly int|null $exit = null,
        public readonly string $refusal = '',
    ) {}
}
