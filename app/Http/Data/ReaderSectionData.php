<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A titled part of a record a reader shows, made of lines, such as a record's log, with how many lines it holds when that
 * is worth showing.
 */
#[TypeScript]
final class ReaderSectionData extends JournalData
{
    /**
     * @param  string  $title
     * @param  list<ReaderLineData>  $lines
     * @param  int|Optional  $count
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(ReaderLineData::class)]
        public readonly array $lines,
        public readonly int|Optional $count = new Optional(),
    ) {}

    /**
     * A section with how many lines it holds beside its title.
     *
     * @param  string  $title
     * @param  list<ReaderLineData>  $lines
     * @return ReaderSectionData
     */
    public static function counted(string $title, array $lines): self
    {
        return self::from(['title' => $title, 'lines' => $lines, 'count' => count($lines)]);
    }

    /**
     * Whether the section holds any line.
     */
    public function hasLines(): bool
    {
        return $this->lines !== [];
    }
}
