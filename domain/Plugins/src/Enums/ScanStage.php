<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

/**
 * What a running scan does with the files.
 */
enum ScanStage: string
{
    case Reading = 'reading';
    case Judging = 'judging';

    /**
     * The stage as a page says it, with how much of it is done once that is more than nothing.
     */
    public function label(int $percentage): string
    {
        if ($this === self::Judging) {
            return __('plugins.scan_stage.judging');
        }

        if ($percentage === 0) {
            return __('plugins.scan_stage.reading');
        }

        return __('plugins.scan_stage.reading_share', ['percentage' => $percentage]);
    }
}
