<?php

declare(strict_types=1);

namespace Domain\Toolkits\Archives\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Domain\Toolkits\Exceptions\ArchiveRefused;

/**
 * The header block of one entry of a tar archive: its path, its size and what kind of entry it is.
 */
final class TarHeader extends JournalDto
{
    /**
     * The block bytes.
     */
    public const int BLOCK_BYTES = 512;

    /**
     * The fields of a header block this reads, at their places in it.
     */
    private const string FIELDS = 'a100name/x24/a12size/x12/a8checksum/a1type/x100/a6magic/x82/a155prefix';

    /**
     * The types of a plain file: the one of today and the one of the first tar.
     */
    private const array FILE_TYPES = [
        '0',
        "\0",
        '',
    ];

    /**
     * An entry that holds the long path of the entry after it, as GNU tar writes it.
     */
    private const string LONG_PATH = 'L';

    /**
     * An entry that holds settings of the entry after it, a long path among them, as POSIX tar writes it.
     */
    private const string SETTINGS = 'x';

    /**
     * The longest path an entry may name for the next one.
     */
    private const int NAME_BYTES_LIMIT = 65_536;

    public function __construct(
        public readonly string $path,
        public readonly int $bytes,
        public readonly string $type,
    ) {}

    /**
     * The header in the block, with the long path the entry before it gave, when there was one.
     *
     * @param  string  $block
     * @param  string  $longPath
     * @return self
     *
     * @throws ArchiveRefused
     */
    public static function fromBlock(string $block, string $longPath): self
    {
        if (strlen($block) !== self::BLOCK_BYTES || ! self::hasRightDigest($block)) {
            throw ArchiveRefused::unreadable();
        }

        $fields = array_map(rtrim(?, "\0 "), unpack(self::FIELDS, $block) ?: []);
        $folder = $fields['magic'] === 'ustar' ? $fields['prefix'] : '';
        $shortPath = ltrim("{$folder}/{$fields['name']}", '/');
        $isFromRoot = Option::fromText($folder)->isEmpty() && str_starts_with($fields['name'], '/');
        $path = $longPath ?: ($isFromRoot ? $fields['name'] : $shortPath);

        return new self($path, (int) octdec($fields['size']), $fields['type']);
    }

    /**
     * Whether the entry is a plain file, not a folder, a link or a device.
     */
    public function isFile(): bool
    {
        return in_array($this->type, self::FILE_TYPES, true);
    }

    /**
     * Whether the entry only holds the path of the one after it.
     */
    public function namesNext(): bool
    {
        return in_array($this->type, [self::LONG_PATH, self::SETTINGS], true) && $this->bytes <= self::NAME_BYTES_LIMIT;
    }

    /**
     * The path the entry's own bytes give the next entry; empty when they give none.
     */
    public function pathIn(string $bytes): string
    {
        if ($this->type === self::LONG_PATH) {
            return rtrim($bytes, "\0");
        }

        if (preg_match('/^\d+ path=([^\n]+)$/m', $bytes, $found) === 1) {
            return $found[1];
        }

        return '';
    }

    /**
     * How many bytes the entry takes after its header, filled up to whole blocks.
     */
    public function paddedBytes(): int
    {
        return (int) ceil($this->bytes / self::BLOCK_BYTES) * self::BLOCK_BYTES;
    }

    /**
     * Whether the block adds up to the digest it carries, its own field counted as spaces.
     */
    private static function hasRightDigest(string $block): bool
    {
        $given = octdec(trim(substr($block, 148, 8), "\0 "));
        $counted = substr_replace($block, str_repeat(' ', 8), 148, 8);

        return $given === array_sum(unpack('C*', $counted) ?: []);
    }
}
