<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * One file of a publish: exactly one of the three is given, and a path once.
 */
final class SentFileData extends CommandData
{
    /**
     * @param  string  $path
     * @param  Option<string>  $text  the whole file
     * @param  Option<list<TextEditData>>  $edits  old words and new ones; each old one stands there exactly once
     * @param  Option<string>  $upload  a file of a chat the actor may read
     */
    public function __construct(
        public readonly string $path,
        public readonly Option $text = new None(),
        public readonly Option $edits = new None(),
        public readonly Option $upload = new None(),
    ) {}

    /**
     * The values of one file.
     *
     * @param  string  $path
     * @param  string|Option<string>|null  $text
     * @param  list<TextEditData>|Option<list<TextEditData>>|null  $edits
     * @param  string|Option<string>|null  $upload
     * @return static
     */
    public static function new(
        string $path,
        string|Option|null $text = null,
        array|Option|null $edits = null,
        string|Option|null $upload = null,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * How many bytes of text it sends: of the whole file, and of the old and new words of its edits.
     */
    public function textBytes(): int
    {
        $edits = array_map(
            static fn (TextEditData $edit): int => strlen($edit->old) + strlen($edit->new),
            $this->edits->getOrElse([]),
        );

        return $this->text->map(strlen(...))->getOrElse(0) + array_sum($edits);
    }
}
