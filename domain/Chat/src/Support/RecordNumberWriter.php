<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Models\Process;
use App\Http\Pages\Contracts\AddressedRecord;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Writes the records a text names by their id, as users see them: by their number, linked to its page.
 */
final readonly class RecordNumberWriter
{
    /**
     * A reference on its own between code marks, any other code, which is left as it is, or a reference in the text.
     */
    private const string REFERENCE = '~`(?<marked>\w+:[0-9a-z]{26})`|(?:```.*?(?:```|\z)|`[^`\n]*`)(*SKIP)(*FAIL)|\b(?<bare>\w+:[0-9a-z]{26})\b~is';

    public function __construct(private RecordTypeRegistry $records) {}

    /**
     * The text with the number of each record it names; a record that is gone or has no number stays as it was written.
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
     * @param  array<string, string>  $names  the name of each record by its reference
     * @return string
     */
    private static function nameFor(array $written, array $names): string
    {
        $text = strtolower(trim($written[0], '`'));
        $reference = RecordReference::fromText($text)->toText();

        return $names[$reference] ?? $written[0];
    }

    /**
     * What each record is shown as, by its reference.
     *
     * @param  list<string>  $references
     * @return array<string, string>
     */
    private function namesOf(array $references): array
    {
        $names = [];

        foreach ($this->records->findRecords(array_map(RecordReference::fromText(...), $references)) as $record) {
            $reference = RecordReference::of($record);

            foreach (self::nameOf($reference, $record) as $name) {
                $names[$reference->toText()] = $name;
            }
        }

        return $names;
    }

    /**
     * The record's type and number, linked to its page when it has one, or a link to the chat; none for any other record
     * without a number.
     *
     * @param  RecordReference  $reference
     * @param  RootModel  $record
     * @return Option<string>
     */
    private static function nameOf(RecordReference $reference, RootModel $record): Option
    {
        if ($record instanceof Inbox) {
            $word = __('chat.record_name');

            return new Some("[{$word}](".route('chats.show', $record->id).')');
        }

        if (! SequenceNumber::numbers($record)) {
            return None::create();
        }

        $number = Option::ensure($record->getAttribute('number'));

        return $number->map(static function (int $number) use ($reference, $record): string {
            if ($record instanceof Process) {
                $name = __('core.process.number', ['number' => $number]);
            } else {
                $name = "{$reference->type} {$number}";
            }

            if ($record instanceof AddressedRecord) {
                return "[{$name}]({$record->address()})";
            }

            return $name;
        });
    }
}
