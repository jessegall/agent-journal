<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Optional;

/**
 * One screen of a version and whether it is shown.
 */
final class ContentScreenData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $state,
        public readonly string|Optional $reason,
    ) {}
}
