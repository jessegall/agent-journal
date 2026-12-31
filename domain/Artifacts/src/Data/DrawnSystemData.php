<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Optional;

/**
 * The design system version a version was drawn with.
 */
final class DrawnSystemData extends JournalData
{
    public function __construct(
        public readonly string $id,
        public readonly int $version,
        public readonly string|Optional $title = new Optional(),
    ) {}
}
