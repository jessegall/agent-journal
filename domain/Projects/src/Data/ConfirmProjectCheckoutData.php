<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * What the prepared checkout starts from: its commit and its branch, both empty for a folder without Git.
 */
final class ConfirmProjectCheckoutData extends JournalData
{
    public function __construct(
        #[Present, Regex('/^([0-9a-f]{40}|[0-9a-f]{64})?$/')]
        public readonly string $commit,
        #[Present, Max(250)]
        public readonly string $branch,
    ) {}
}
