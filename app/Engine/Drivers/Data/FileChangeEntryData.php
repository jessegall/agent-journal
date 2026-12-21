<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of a file change: added, removed or kept as context, with its text, which is empty for an empty line.
 */
#[TypeScript]
final class FileChangeEntryData extends JournalData
{
    /**
     * The added.
     */
    public const string ADDED = 'add';

    /**
     * The removed.
     */
    public const string REMOVED = 'del';

    /**
     * The kept.
     */
    public const string KEPT = 'context';

    public function __construct(
        public readonly string $type,
        #[Present]
        public readonly string $text,
    ) {}

    /**
     * How many of the rows are of the type.
     *
     * @param  list<self>  $items
     * @param  string  $type
     * @return int
     */
    public static function countOf(array $items, string $type): int
    {
        $count = 0;

        foreach ($items as $item) {
            $count += $item->type === $type ? 1 : 0;
        }

        return $count;
    }

    /**
     * The row of a patch line: its first character says whether it was added, removed or kept.
     *
     * @param  string  $line
     * @return self
     */
    public static function fromString(string $line): self
    {
        $type = match (substr($line, 0, 1)) {
            '+' => self::ADDED,
            '-' => self::REMOVED,
            default => self::KEPT,
        };

        return new self($type, substr($line, 1));
    }
}
