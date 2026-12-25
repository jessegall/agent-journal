<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ExternalId;
use Domain\JournalLinks\Data\Contract\ChangeData;
use Domain\JournalLinks\Support\OutsideName;
use Domain\JournalLinks\Support\SharedId;

/**
 * A file of a message that crosses between two journals, once what was sent about it is checked.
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
     * What is read of a file, each empty until the other journal gives it.
     */
    private const array NOTHING = [
        'id' => null,
        'name' => null,
        'size' => null,
    ];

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
        #[ExternalId('another journal')]
        public readonly string $id,
        public readonly string $name,
        public readonly int $size,
    ) {}

    /**
     * The files of the message the change is about; what is not sent whole is left out.
     *
     * @param  ChangeData  $change
     * @return list<self>
     */
    public static function listOf(ChangeData $change): array
    {
        $files = [];

        foreach (self::givenIn($change) as $given) {
            foreach (self::of($given) as $file) {
                $files[$file->id] = $file;
            }
        }

        return array_values($files);
    }

    /**
     * What the change says about files, as many as one message may have; nothing when that is no list.
     *
     * @param  ChangeData  $change
     * @return array<array-key, mixed>
     */
    private static function givenIn(ChangeData $change): array
    {
        if (! is_array($change->files)) {
            return [];
        }

        return array_slice($change->files, 0, self::MOST);
    }

    /**
     * The file as it was given; none when something of it is missing or not what it says it is.
     *
     * @param  mixed  $given
     * @return Option<self>
     */
    private static function of(mixed $given): Option
    {
        if (! is_array($given)) {
            return new None();
        }

        ['id' => $id, 'name' => $name, 'size' => $size] = [...self::NOTHING, ...$given];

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
