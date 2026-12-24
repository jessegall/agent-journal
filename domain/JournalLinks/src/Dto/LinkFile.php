<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\JournalLinks\Data\Contract\ChangeData;
use Domain\JournalLinks\Support\OutsideName;
use Domain\JournalLinks\Support\SharedId;

/**
 * A file of a message that crosses between two journals, once what is told of it was checked.
 */
final class LinkFile extends JournalDto
{
    /**
     * The most bytes of a file, as in a chat here.
     */
    public const int MOST_BYTES = 20_971_520;

    /**
     * How many files of one message cross.
     */
    private const int MOST = 10;

    /**
     * How long its name may be.
     */
    private const int NAME_LENGTH = 120;

    /**
     * @param  string  $id  its id in the journal it was given in
     * @param  string  $name
     * @param  int  $size
     */
    private function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly int $size,
    ) {}

    /**
     * The files of the message the change is about; what is not told whole is left out.
     *
     * @param  ChangeData  $change
     * @return list<self>
     */
    public static function listOf(ChangeData $change): array
    {
        $files = [];

        foreach (is_array($change->files) ? array_slice($change->files, 0, self::MOST) : [] as $given) {
            foreach (self::of($given) as $file) {
                $files[$file->id] = $file;
            }
        }

        return array_values($files);
    }

    /**
     * The file as it was told; none when something of it is missing or not what it says it is.
     *
     * @param  mixed  $given
     * @return Option<self>
     */
    private static function of(mixed $given): Option
    {
        [$id, $name, $size] = is_array($given)
            ? [$given['id'] ?? '', $given['name'] ?? '', $given['size'] ?? 0]
            : ['', '', 0];

        if (! SharedId::isOne($id) || ! is_string($name) || ! is_int($size) || $size < 0) {
            return new None();
        }

        return new Some(new self($id, self::plainNameOf($name), $size));
    }

    /**
     * The name alone, without a folder and never one that hides itself.
     */
    private static function plainNameOf(string $given): string
    {
        $name = basename(str_replace('\\', '/', $given));

        return OutsideName::of(ltrim($name, '. '), self::NAME_LENGTH);
    }
}
