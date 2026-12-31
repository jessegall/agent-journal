<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Projects\Dto\FolderEntry;
use App\Engine\Search\SearchHit;
use App\Http\Data\Concerns\HasOfferedAction;
use Carbon\CarbonImmutable;
use Illuminate\Support\Number;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of a reader's section, such as a record's log line: its text with an optional line under it, and at its right
 * end an optional value, such as its time, and an optional action on it, such as Review; a line about something that
 * fills up, such as a disk, has a bar of how full it is, and a line that stands for a record links to it whole.
 */
#[TypeScript]
final class ReaderLineData extends JournalData
{
    use HasOfferedAction;

    public function __construct(
        public readonly string $text,
        public readonly string|Optional $note,
        public readonly PageActionData|Optional $action = new Optional(),
        public readonly string|Optional $line = new Optional(),
        public readonly UsageData|Optional $usage = new Optional(),
        public readonly string|Optional $href = new Optional(),
        public readonly CarbonImmutable|Optional $time = new Optional(),
        public readonly ListFactsData|Optional $facts = new Optional(),
    ) {}

    /**
     * The line with the facts of its record under it.
     */
    public function withFacts(ListFactsData $facts): self
    {
        return clone ($this, ['facts' => $facts]);
    }

    /**
     * The line with another text.
     */
    public function saying(string $text): self
    {
        return clone ($this, ['text' => $text]);
    }

    /**
     * The line with the moment it is about.
     */
    public function at(CarbonImmutable $time): self
    {
        return clone ($this, ['time' => $time]);
    }

    /**
     * A line of text with its note at the end.
     */
    public static function withNote(string $text, string $note): self
    {
        return new self($text, $note);
    }

    /**
     * A line about a record with a line under it, the whole of it a link to the record.
     */
    public static function linkingTo(string $text, string $line, string $href): self
    {
        return self::from([
            'text' => $text,
            'line' => $line,
            'href' => $href,
        ]);
    }

    /**
     * A line about a record as search shows it, the whole of it a link to the record.
     */
    public static function fromSearchHit(SearchHit $hit): self
    {
        return self::from([
            'text' => $hit->title,
            'href' => $hit->address,
            ...$hit->line->map(static fn (string $line): array => ['line' => $line])->getOrElse([]),
        ]);
    }

    /**
     * A line about a record with a time under it, shown in the viewer's own time zone, the whole of it a link to the record.
     */
    public static function linkingToWithTime(string $text, CarbonImmutable $time, string $href): self
    {
        return self::from([
            'text' => $text,
            'time' => $time,
            'href' => $href,
        ]);
    }

    /**
     * A line of text with a time under it, shown in the viewer's own time zone.
     */
    public static function withTime(string $text, CarbonImmutable $time): self
    {
        return self::from([
            'text' => $text,
            'time' => $time,
        ]);
    }

    /**
     * A line of text with a line under it.
     */
    public static function withLineUnder(string $text, string $line): self
    {
        return self::from([
            'text' => $text,
            'line' => $line,
        ]);
    }

    /**
     * A file or folder with its size.
     */
    public static function fromFolderEntry(FolderEntry $entry): self
    {
        return self::from([
            'text' => $entry->name,
            'note' => Number::fileSize($entry->bytes),
        ]);
    }

    /**
     * A line with a line under it and an action on it, such as a record with its state and Open.
     */
    public static function withLineAndAction(string $text, string $line, PageActionData $action): self
    {
        return self::from([
            'text' => $text,
            'line' => $line,
            'action' => $action,
        ]);
    }

    /**
     * A line with an action on it and nothing else, such as a page to open.
     */
    public static function ofAction(string $text, PageActionData $action): self
    {
        return self::from([
            'text' => $text,
            'action' => $action,
        ]);
    }

    /**
     * A line with its note and an action on it.
     */
    public static function withAction(string $text, string $note, PageActionData $action): self
    {
        return new self($text, $note, $action);
    }
}
