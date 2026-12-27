<?php

declare(strict_types=1);

namespace Domain\Toolkits\Archives;

use App\Engine\Files\RelativePath;
use Domain\Toolkits\Archives\Dto\ArchiveMember;
use Domain\Toolkits\Exceptions\ArchiveRefused;
use Illuminate\Support\Str;

/**
 * What a release archive may hold: a bounded number of files, a bounded size once unpacked, and only paths inside it.
 */
final class ArchiveMemberValidator
{
    private const int MEMBERS_LIMIT = 20_000;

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
     * Refuses a path that leads out of the archive. One that starts at the folder itself, as many archives write, does not.
     *
     * @param  string  $path
     *
     * @throws ArchiveRefused
     */
    private static function assertInside(string $path): void
    {
        $relative = Str::chopStart($path, './');

        if (! RelativePath::staysInside($relative)) {
            throw ArchiveRefused::outside($path);
        }
    }
}
