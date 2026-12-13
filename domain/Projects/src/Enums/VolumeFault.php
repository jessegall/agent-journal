<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

/**
 * Why a volume needs a look.
 */
enum VolumeFault: string
{
    case NotRecorded = 'not-recorded';
    case WrongLabels = 'other-labels';

    /**
     * The words the list says it with.
     */
    public function label(): string
    {
        return match ($this) {
            self::NotRecorded => __('projects.volume_fault.label.not_recorded'),
            self::WrongLabels => __('projects.volume_fault.label.other_labels'),
        };
    }
}
