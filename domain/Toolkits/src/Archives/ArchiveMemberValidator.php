<?php

declare(strict_types=1);

namespace Domain\Toolkits\Archives;

use Domain\Toolkits\Archives\Dto\ArchiveMember;
use Domain\Toolkits\Exceptions\ArchiveRefused;

/**
 * What a release archive may hold: a bounded number of files, a bounded size once unpacked, and only paths inside it.
 */
final class ArchiveMemberValidator
{
    /**
     * The members limit.
     */
    private const int MEMBERS_LIMIT = 20_000;

    /**
     * The bytes limit.
     */
    private const int BYTES_LIMIT = 1_000_000_000;

    /**
     * The files of the archive, each checked as it is read.
     *
     * @param  iterable<ArchiveMember>  $members
     * @return list<ArchiveMember>
     *
     * @throws ArchiveRefused
     */
    public static function checked(iterable $members): array
    {
        $checked = [];
        $bytes = 0;

        foreach ($members as $member) {
            self::assertInside($member->path);

            $checked[] = $member;

            $bytes += $member->bytes;

            self::assertWithinLimits(count($checked), $bytes);
        }

        return $checked;
    }

    /**
     * Refuses an archive with more files or more bytes than a release needs.
     *
     * @param  int  $count
     * @param  int  $bytes
     *
     * @throws ArchiveRefused
     */
    private static function assertWithinLimits(int $count, int $bytes): void
    {
        if ($count > self::MEMBERS_LIMIT || $bytes > self::BYTES_LIMIT) {
            throw ArchiveRefused::tooLarge();
        }
    }

    /**
     * Refuses a path that leads out of the archive: one from the root, with a step up, a drive, a backslash or a NUL.
     *
     * @param  string  $path
     *
     * @throws ArchiveRefused
     */
    private static function assertInside(string $path): void
    {
        $isInside = preg_match('~^(?!/)(?![A-Za-z]:)(?!.*(?:^|/)\.\.(?:/|$))[^\x00\\\\]+$~', $path) === 1;

        if (! $isInside) {
            throw ArchiveRefused::outside($path);
        }
    }
}
