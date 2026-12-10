<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Enums;

/**
 * What a command segment does to files, as the parser knows it.
 *
 * @deprecated
 */
enum ShellEffect: string
{
    case ReadsOnly = 'reads_only';
    case ChangesFiles = 'changes_files';
    case Unknown = 'unknown';

    public function changesFiles(): bool
    {
        return $this !== self::ReadsOnly;
    }
}
