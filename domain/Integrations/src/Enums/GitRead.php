<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

/**
 * The two reads of a repository's Git a clone makes over smart HTTP: the advertisement of its refs, then the pack.
 *
 * @deprecated
 */
enum GitRead: string
{
    case Advertisement = 'info/refs';
    case Pack = 'git-upload-pack';

    public function path(): string
    {
        return $this->value;
    }

    public function accepts(): string
    {
        return match ($this) {
            self::Advertisement => 'application/x-git-upload-pack-advertisement',
            self::Pack => 'application/x-git-upload-pack-result',
        };
    }

    public function contentType(): string
    {
        return match ($this) {
            self::Advertisement => '',
            self::Pack => 'application/x-git-upload-pack-request',
        };
    }
}
