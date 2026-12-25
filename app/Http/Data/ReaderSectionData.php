<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Http\Support\RecordNumberWriter;
use Closure;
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
        return self::withTotal($title, $lines, count($lines));
    }

    /**
     * A section that shows some of the lines, with how many there are in all.
     *
     * @param  string  $title
     * @param  list<ReaderLineData>  $lines
     * @param  int  $total
     * @return ReaderSectionData
     */
    public static function withTotal(string $title, array $lines, int $total): self
    {
        return self::from([
            'title' => $title,
            'lines' => $lines,
            'count' => $total,
        ]);
    }

    /**
     * The section, each line with only the action that is offered.
     *
     * @param  Closure(PageActionData): bool  $isOffered
     * @return self
     */
    public function offering(Closure $isOffered): self
    {
        $lines = array_map(
            static fn (ReaderLineData $line): ReaderLineData => $line->offering($isOffered),
            $this->lines,
        );

        return clone ($this, ['lines' => $lines]);
    }

    /**
     * The section, each record its lines name by an id shown by its number, linked to its page.
     */
    public function withNamedRecords(RecordNumberWriter $numbers): self
    {
        $texts = $numbers->textsOf(array_column($this->lines, 'text'));

        $lines = array_map(
            static fn (ReaderLineData $line, string $text): ReaderLineData => $line->saying($text),
            $this->lines,
            $texts,
        );

        return clone ($this, ['lines' => $lines]);
    }

    /**
     * Whether the section holds any line.
     */
    public function hasLines(): bool
    {
        return $this->lines !== [];
    }

    /**
     * A section with a line for each text.
     *
     * @param  string  $title
     * @param  list<string>  $texts
     * @return self
     */
    public static function ofTexts(string $title, array $texts): self
    {
        return self::from([
            'title' => $title,
            'lines' => array_map(static fn (string $text): array => ['text' => $text], $texts),
        ]);
    }
}
