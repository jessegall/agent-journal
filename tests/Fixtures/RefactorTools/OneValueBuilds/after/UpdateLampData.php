<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OneValueBuilds;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Optional;
use Tests\Fixtures\RefactorTools\OneValueBuilds\LampStatus;

/**
 * The values a lamp changes; its own build from one status is left.
 */
final class UpdateLampData extends JournalData
{
    public function __construct(
        public readonly LampStatus|Optional $status,
        public readonly string|Optional $label,
    ) {}
    /**
     * The value with only its status given.
     */
    public static function fromLampStatus(LampStatus $status): self
    {
        return self::from(['status' => $status]);
    }

    public static function switchedOn(): self
    {
        return self::from(['status' => LampStatus::On]);
    }
}
