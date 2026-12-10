<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

/**
 * Where cloning a picked repository into a new project stands.
 *
 * @deprecated
 */
enum GithubImportStatus: string
{
    case Waiting = 'waiting';
    case Cloning = 'cloning';
    case Cloned = 'cloned';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function hasEnded(): bool
    {
        return match ($this) {
            self::Waiting, self::Cloning => false,
            self::Cloned, self::Failed, self::Cancelled => true,
        };
    }
}
