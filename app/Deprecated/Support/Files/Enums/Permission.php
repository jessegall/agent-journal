<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Files\Enums;

use App\Deprecated\Support\Files\Enums\RootFolder;
/**
 * Who may read a file the funnel writes: everyone, or its owner alone, as a secret must be.
 *
 * @deprecated
 */
enum Permission: string
{
    case Shared = 'shared';
    case OwnerOnly = 'owner-only';

    /**
     * Anyone may write: only for a short-lived probe folder that holds nothing.
     */
    case Open = 'open';

    /**
     * Anyone may pass through to a folder inside it, and only its owner may list it: a journal folder that holds
     * private folders a container has to mount.
     */
    case PassThrough = 'pass-through';

    /**
     * The permissions a new file of a root folder gets when the caller names none: a private root folder's files are its owner's.
     */
    public static function of(RootFolder $rootFolder): self
    {
        if ($rootFolder->isPrivate()) {
            return self::OwnerOnly;
        }

        return self::Shared;
    }

    /**
     * The mode of a folder made for files of these permissions: entered by everyone, or by its owner alone.
     */
    public function folderMode(): int
    {
        return match ($this) {
            self::Shared => 0o755,
            self::OwnerOnly => 0o700,
            self::Open => 0o777,
            self::PassThrough => 0o711,
        };
    }

    /**
     * The mode of each missing folder made above a folder of these permissions: a private folder's parents can be
     * passed through, as Docker must to mount it, but not listed.
     */
    public function parentFolderMode(): int
    {
        return match ($this) {
            self::Shared, self::Open => 0o755,
            self::OwnerOnly, self::PassThrough => 0o711,
        };
    }

    public function mode(): int
    {
        return match ($this) {
            self::Shared => 0o644,
            self::OwnerOnly, self::PassThrough => 0o600,
            self::Open => 0o666,
        };
    }
}
