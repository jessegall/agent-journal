<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Models\Process;
use App\Http\Data\RecordNameData;
use App\Http\Pages\Contracts\AddressedRecord;
use App\Http\Pages\Contracts\RecordNameSource;

/**
 * Writes the records a text names by their id, as users see them: by their number, linked to its page.
 */
final readonly class RecordNumberWriter
{
    /**
     * A reference on its own between code marks, any other code, which is left as it is, or a reference in the text.
     */
    private const string REFERENCE = '~`(?<marked>\w+:[0-9a-z]{26})`|(?:```.*?(?:```|\z)|`[^`\n]*`)(*SKIP)(*FAIL)|\b(?<bare>\w+:[0-9a-z]{26})\b~is';

    public function __construct(
        private RecordTypeRegistry $records,
        private Journal $journal,
        private CurrentActor $current,
    ) {}

    /**
     * The text with the number of each record it names; one that is gone, that the reader may not see or
     * that has no number stays as it was written.
     */
    public function textOf(string $text): string
    {
        return $this->textsOf([$text])[0];
    }

    /**
     * The texts with the number of each record they name, all records read at once.
     *
     * @template TKey of array-key
     *
     * @param  array<TKey, string>  $texts
     * @return array<TKey, string>
     */
    public function textsOf(array $texts): array
    {
        $references = [];

        foreach ($texts as $text) {
            array_push($references, ...self::referencesIn($text));
        }

        if ($references === []) {
            return $texts;
        }

        $names = $this->namesOf(array_values(array_unique($references)));
        $named = self::nameFor(?, $names);

        return array_map(preg_replace_callback(self::REFERENCE, $named, ?), $texts);
    }

    /**
     * What stands in the text for each record it names, by the reference as it is written there.
     *
     * @param  string  $text
     * @return array<string, RecordNameData>
     */
    public function namesIn(string $text): array
    {
        $references = array_values(array_unique(self::referencesIn($text)));

        if ($references === []) {
            return [];
        }

        $names = $this->namesOf($references);
        $written = [];

        foreach ($references as $reference) {
            foreach (Option::fromArraysValue($names, RecordReference::fromText($reference)->toText()) as $name) {
                $written[$reference] = $name;
            }
        }

        return $written;
    }

    /**
     * The references in the text, in small letters.
     *
     * @param  string  $text
     * @return list<string>
     */
    private static function referencesIn(string $text): array
    {
        preg_match_all(self::REFERENCE, $text, $written);

        $references = array_filter([...$written['marked'], ...$written['bare']]);

        return array_values(array_map(strtolower(...), $references));
    }

    /**
     * What stands in the text for the reference: the name of its record, or else the reference as it was written.
     *
     * @param  array<array-key, string>  $written  the groups of the pattern, the whole reference first
     * @param  array<string, RecordNameData>  $names  the name of each record by its reference
     * @return string
     */
    private static function nameFor(array $written, array $names): string
    {
        $text = strtolower(trim($written[0], '`'));
        $reference = RecordReference::fromText($text)->toText();

        return Option::fromArraysValue($names, $reference)
            ->map(static fn (RecordNameData $name): string => $name->toMarkdown())
            ->getOrElse($written[0]);
    }

    /**
     * What each record is shown as, by its reference; a record that is gone, or that the actor who acts now may not see, has
     * none.
     *
     * @param  list<string>  $references
     * @return array<string, RecordNameData>
     */
    private function namesOf(array $references): array
    {
        $named = array_map(RecordReference::fromText(...), $references);
        $hidden = $this->current->acting()->map($this->records->hiddenFrom(?, $named))->getOrElse([]);
        $shown = array_filter($named, static fn (RecordReference $one): bool => ! array_any($hidden, $one->equals(...)));
        $names = [];

        foreach ($this->records->findRecords(array_values($shown)) as $record) {
            foreach ($this->nameOf($record) as $name) {
                $names[RecordReference::of($record)->toText()] = $name;
            }
        }

        return $names;
    }

    /**
     * What the record is called, by its number or by the domain that names it; none for any other record without a number.
     *
     * @param  RootModel  $record
     * @return Option<RecordNameData>
     */
    private function nameOf(RootModel $record): Option
    {
        if (SequenceNumber::numbers($record)) {
            return Option::ensure($record->getAttribute('number'))->map(self::numberedName($record, ?));
        }

        foreach ($this->journal->extensions()->implementing(RecordNameSource::class)->make() as $source) {
            foreach ($source->nameOf($record) as $name) {
                return new Some($name);
            }
        }

        return new None();
    }

    /**
     * The type and the number of the record, with its page when it has one.
     */
    private static function numberedName(RootModel $record, int $number): RecordNameData
    {
        $type = RecordReference::of($record)->type;
        $isProcess = $record instanceof Process;
        $label = $isProcess ? __('core.process.number', ['number' => $number]) : "{$type} {$number}";

        if ($record instanceof AddressedRecord) {
            return new RecordNameData($label, new Some($record->address()));
        }

        return new RecordNameData($label);
    }
}
