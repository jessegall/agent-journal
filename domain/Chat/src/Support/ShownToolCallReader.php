<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\JournalTool;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use Illuminate\Support\Str;

/**
 * Gives the tool calls of a chat as far as a viewer may read them.
 */
final readonly class ShownToolCallReader
{
    public function __construct(private RecordTypeRegistry $records) {}

    /**
     * The calls, each journal tool's call about a record the viewer may not see as its tool's name alone.
     *
     * @param  Actor  $viewer
     * @param  list<DriverRunToolCall>  $calls
     * @return list<DriverRunToolCall>
     */
    public function shownTo(Actor $viewer, array $calls): array
    {
        $closableTypes = $this->records->closableTypes();
        $viewerOnlyTypes = $this->records->viewerOnlyTypes();
        $named = [];

        foreach ($calls as $key => $call) {
            $named[$key] = self::namedBy($call, $closableTypes, $viewerOnlyTypes);
        }

        $references = [];

        foreach ($named as $records) {
            array_push($references, ...$records->getOrElse([]));
        }

        $hidden = $this->hiddenRecords($references, $viewer);
        $hiddenTexts = array_map(static fn (RecordReference $record): string => $record->toText(), $hidden);
        $shown = [];

        foreach ($calls as $key => $call) {
            $isShown = $named[$key]->map(self::isNoneOf(?, $hiddenTexts))->getOrElse(false);

            $shown[] = $isShown ? $call : $call->withheld();
        }

        return $shown;
    }

    /**
     * The records a journal tool's call names that can be closed; none when a tool about records only their viewers may
     * see names none, as nothing then shows whose words the call holds.
     *
     * @param  DriverRunToolCall  $call
     * @param  list<string>  $closableTypes
     * @param  list<string>  $viewerOnlyTypes
     * @return Option<list<RecordReference>>
     */
    private static function namedBy(DriverRunToolCall $call, array $closableTypes, array $viewerOnlyTypes): Option
    {
        if (! JournalTool::isNamed($call->toolName()) || $closableTypes === []) {
            return new Some([]);
        }

        $text = implode(' ', [$call->input, ...$call->output]);
        $named = self::referencesIn($text, $closableTypes);
        $tool = JournalTool::nameOf($call->toolName());

        foreach ($closableTypes as $type) {
            if (! str_starts_with($tool, Str::plural($type).'_')) {
                continue;
            }

            $ofSubject = self::idsIn($text, $type);

            array_push($named, ...$ofSubject);

            if ($named === [] && in_array($type, $viewerOnlyTypes, true)) {
                return new None();
            }
        }

        return new Some($named);
    }

    /**
     * The references of the types written as type:id in the text.
     *
     * @param  string  $text
     * @param  list<string>  $types
     * @return list<RecordReference>
     */
    private static function referencesIn(string $text, array $types): array
    {
        $pattern = '~\b(?:'.implode('|', $types).'):[0-9a-z]{26}\b~i';

        preg_match_all($pattern, $text, $written);

        return array_map(
            static fn (string $reference): RecordReference => RecordReference::fromText(strtolower($reference)),
            $written[0],
        );
    }

    /**
     * The records of the type whose ids the text of a call of its own tools gives under `id`, the type or its parent.
     *
     * @param  string  $text
     * @param  string  $type
     * @return list<RecordReference>
     */
    private static function idsIn(string $text, string $type): array
    {
        $keys = implode('|', ['id', $type, 'parent'.Str::studly($type)]);

        preg_match_all('~"(?:'.$keys.')\\\\*"\s*:\s*\\\\*"([0-9a-z]{26})\b~i', $text, $written);

        return array_map(
            static fn (string $id): RecordReference => new RecordReference($type, strtolower($id)),
            $written[1],
        );
    }

    /**
     * Whether none of the records is among the hidden ones.
     *
     * @param  list<RecordReference>  $records
     * @param  list<string>  $hiddenTexts
     * @return bool
     */
    private static function isNoneOf(array $records, array $hiddenTexts): bool
    {
        foreach ($records as $record) {
            if (in_array($record->toText(), $hiddenTexts, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The records the viewer may not see.
     *
     * @param  list<RecordReference>  $references
     * @param  Actor  $viewer
     * @return list<RecordReference>
     */
    private function hiddenRecords(array $references, Actor $viewer): array
    {
        if ($references === []) {
            return [];
        }

        return $this->records->hiddenFrom($viewer, $references);
    }
}
