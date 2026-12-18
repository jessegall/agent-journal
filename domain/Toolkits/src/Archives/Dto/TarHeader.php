<?php

declare(strict_types=1);

namespace Domain\Toolkits\Archives\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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
     * The type of a plain file; the first tar wrote a plain file without a type.
     */
    private const string FILE_TYPE = '0';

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

    /**
     * @param  string  $path
     * @param  int  $bytes
     * @param  Option<string>  $type
     */
    public function __construct(
        public readonly string $path,
        public readonly int $bytes,
        public readonly Option $type = new None(),
    ) {}

    /**
     * The header in the block, with the long path the entry before it gave, when there was one.
     *
     * @param  string  $block
     * @param  Option<string>  $longPath
     * @return self
     *
     * @throws ArchiveRefused
     */
    public static function fromBlock(string $block, Option $longPath = new None()): self
    {
        if (strlen($block) !== self::BLOCK_BYTES || ! self::hasRightDigest($block)) {
            throw ArchiveRefused::unreadable();
        }

        $values = unpack(self::FIELDS, $block) ?: [];
        $fields = array_map(rtrim(?, "\0 "), $values);
        $headerPath = self::headerPathOf($fields);
        $path = $longPath->getOrElse($headerPath);
        $type = Option::fromValue($fields['type']);

        return new self($path, (int) octdec($fields['size']), $type);
    }

    /**
     * Whether the entry is a plain file, not a folder, a link or a device.
     */
    public function isFile(): bool
    {
        return $this->type->map(self::isFileType(...))->getOrElse(true);
    }

    /**
     * Whether the entry only holds the path of the one after it.
     */
    public function namesNext(): bool
    {
        $isNamingType = $this->type->filter(self::isNamingType(...))->isDefined();

        return $isNamingType && $this->bytes <= self::NAME_BYTES_LIMIT;
    }

    /**
     * The path the entry's own bytes give the next entry; none when they give none.
     *
     * @param  string  $bytes
     * @return Option<string>
     */
    public function pathIn(string $bytes): Option
    {
        if ($this->type->select(self::LONG_PATH)->isDefined()) {
            return Option::fromValue(rtrim($bytes, "\0"));
        }

        if (preg_match('/^\d+ path=([^\n]+)$/m', $bytes, $found) === 1) {
            return new Some($found[1]);
        }

        return new None();
    }

    /**
     * How many bytes the entry takes after its header, filled up to whole blocks.
     */
    public function paddedBytes(): int
    {
        return (int) ceil($this->bytes / self::BLOCK_BYTES) * self::BLOCK_BYTES;
    }

    /**
     * The path the header itself names: its name, after the folder a ustar header puts before it.
     *
     * @param  array<string, string>  $fields
     * @return string
     */
    private static function headerPathOf(array $fields): string
    {
        foreach (self::folderOf($fields) as $folder) {
            return ltrim("{$folder}/{$fields['name']}", '/');
        }

        return $fields['name'];
    }

    /**
     * The folder a ustar header puts before the entry's name; none in an older header or when it names none.
     *
     * @param  array<string, string>  $fields
     * @return Option<string>
     */
    private static function folderOf(array $fields): Option
    {
        if ($fields['magic'] !== 'ustar') {
            return new None();
        }

        return Option::fromValue($fields['prefix']);
    }

    /**
     * Whether the type is the one of a plain file.
     */
    private static function isFileType(string $type): bool
    {
        return $type === self::FILE_TYPE;
    }

    /**
     * Whether the type is one of an entry that holds the path of the entry after it.
     */
    private static function isNamingType(string $type): bool
    {
        return in_array($type, [self::LONG_PATH, self::SETTINGS], true);
    }

    /**
     * Whether the block adds up to the digest it carries, its own field counted as spaces.
     */
    private static function hasRightDigest(string $block): bool
    {
        $given = octdec(trim(substr($block, 148, 8), "\0 "));
        $counted = substr_replace($block, str_repeat(' ', 8), 148, 8);

        $bytes = unpack('C*', $counted) ?: [];

        return $given === array_sum($bytes);
    }
}
