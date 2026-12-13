<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

/**
 * What the last inspection found of a storage.
 */
enum ProjectStorageStatus: string
{
    case NotChecked = 'not-checked';
    case Ready = 'ready';
    case Missing = 'missing';
    case Changed = 'changed';

    /**
     * The words the project's reader says it with.
     */
    public function label(): string
    {
        return match ($this) {
            self::NotChecked => __('projects.storage_status.label.not_checked'),
            self::Ready => __('projects.storage_status.label.ready'),
            self::Missing => __('projects.storage_status.label.missing'),
            self::Changed => __('projects.storage_status.label.changed'),
        };
    }
}
