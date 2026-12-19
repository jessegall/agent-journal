<?php

declare(strict_types=1);

namespace Domain\Toolkits\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Archives\Dto\ArchiveMember;
use Illuminate\Support\Number;
use Throwable;

/**
 * Thrown when a release archive cannot be used: it is not what was expected, or holds what it may not.
 */
final class ArchiveRefused extends DomainRefusal
{
    /**
     * The named members.
     */
    private const int NAMED_MEMBERS = 5;

    /**
     * Refuses a download that is no ZIP or tar.gz, or a damaged or encrypted one.
     */
    public static function unreadable(): self
    {
        return new self('archive.unreadable', __('toolkits.archive_refused.unreadable'));
    }

    /**
     * Refuses an archive with more or larger files than a tool needs.
     */
    public static function tooLarge(): self
    {
        return new self('archive.too_large', __('toolkits.archive_refused.too_large'));
    }

    /**
     * Refuses an archive that holds a path outside itself.
     */
    public static function outside(string $path): self
    {
        return new self('archive.outside', __('toolkits.archive_refused.outside', ['path' => $path]));
    }

    /**
     * Refuses a file the archive does not hold, naming the largest it does.
     *
     * @param  string  $path
     * @param  list<ArchiveMember>  $members
     * @return self
     */
    public static function missing(string $path, array $members): self
    {
        return new self('archive.missing', __('toolkits.archive_refused.missing', [
            'path' => $path,
            'members' => self::largestNamed($members),
        ]));
    }

    /**
     * Refuses an archive whose check stopped before it ended.
     */
    public static function unfinished(): self
    {
        return new self('archive.unfinished', __('toolkits.archive_refused.unfinished'));
    }

    /**
     * Refuses a link that is not a public https link.
     */
    public static function notPublic(Throwable $cause): self
    {
        return new self('archive.not_public', __('toolkits.archive_refused.not_public'), previous: $cause);
    }

    /**
     * Refuses a link that does not answer with a file.
     *
     * @param  Option<Throwable>  $previous
     * @return self
     */
    public static function unreachable(Option $previous = new None()): self
    {
        return new self('archive.unreachable', __('toolkits.archive_refused.unreachable'), previous: $previous);
    }

    /**
     * Refuses a download whose bytes do not match the SHA-256 its author gave.
     */
    public static function digest(string $found, string $given): self
    {
        return new self('archive.digest', __('toolkits.archive_refused.digest', [
            'found' => substr($found, 0, 12),
            'given' => substr($given, 0, 12),
        ]));
    }

    /**
     * Refuses a program made for another kind of processor.
     */
    public static function architecture(string $path, string $platform): self
    {
        return new self('archive.architecture', __('toolkits.archive_refused.architecture', [
            'path' => $path,
            'platform' => $platform,
        ]));
    }

    /**
     * Refuses to save an archive that was not checked, or that is saved already.
     */
    public static function notChecked(): self
    {
        return new self('archive.not_checked', __('toolkits.archive_refused.not_checked'));
    }

    /**
     * The archive's files by name, the largest first, at most a handful, each with its size.
     *
     * @param  list<ArchiveMember>  $members
     * @return string
     */
    private static function largestNamed(array $members): string
    {
        usort($members, self::byLargest(...));

        $largest = array_slice($members, 0, self::NAMED_MEMBERS);
        $named = array_map(self::namedWithSize(...), $largest);

        return implode(', ', $named);
    }

    /**
     * Sorts the larger file before the smaller.
     */
    private static function byLargest(ArchiveMember $first, ArchiveMember $second): int
    {
        return $second->bytes <=> $first->bytes;
    }

    /**
     * One file's path with its size.
     */
    private static function namedWithSize(ArchiveMember $member): string
    {
        return $member->path.' ('.Number::fileSize($member->bytes, 1).')';
    }
}
