<?php

declare(strict_types=1);

namespace App\Engine\States\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\ComparablePath;
use App\Engine\States\Enums\ToolOrigin;

/**
 * Which tools a rule is about. An empty list leaves its side open, so a condition with nothing in it holds for every tool.
 */
final class ToolConditionData extends JournalData
{
    /**
     * @param  ToolOrigin  $origin
     * @param  list<ToolType>  $types
     * @param  list<string>  $journalTools  names of tools of the journal, such as tasks_create
     * @param  list<string>  $exceptJournalTools
     * @param  list<string>  $folders  it holds only when the tool changes a file outside all of these
     * @param  bool  $isToolSearchLeftOut  whether a tool that only finds other tools is left out
     * @param  array<string, string>  $exceptToolsGiven  by each tool of the journal the field that leaves it out
     * @param  list<string>  $givenValues  what that field has to hold, such as the inbox a message goes to
     * @param  Option<string>  $inputField  a field of the input the tool was given
     * @param  Option<string>  $inputPrefix  what the value of that field begins with
     * @param  list<string>  $inputValues  or the values it is one of
     * @param  list<string>  $driverTools  full names of tools of a driver
     * @param  list<string>  $pathEndings  endings, such as .vue, of a file the tool writes
     * @param  list<string>  $onlyGiven  it holds only when a tool of the journal is given one of these
     * @param  Option<string>  $inputSuffix  what the value that begins with the prefix also ends with
     */
    public function __construct(
        public readonly ToolOrigin $origin = ToolOrigin::Anywhere,
        public readonly array $types = [],
        public readonly array $journalTools = [],
        public readonly array $exceptJournalTools = [],
        public readonly array $folders = [],
        public readonly bool $isToolSearchLeftOut = false,
        public readonly array $exceptToolsGiven = [],
        public readonly array $givenValues = [],
        public readonly Option $inputField = new None(),
        public readonly Option $inputPrefix = new None(),
        public readonly array $inputValues = [],
        public readonly array $driverTools = [],
        public readonly array $pathEndings = [],
        public readonly array $onlyGiven = [],
        public readonly Option $inputSuffix = new None(),
    ) {}

    // ----------[ Constructors ]----------

    /**
     * The condition that holds for every tool.
     */
    public static function everyTool(): self
    {
        return self::from();
    }

    /**
     * The condition that holds for the tools of these types.
     */
    public static function ofTypes(ToolType $type, ToolType ...$more): self
    {
        return self::from(['types' => [$type, ...array_values($more)]]);
    }

    /**
     * The condition that holds for these tools of the journal.
     *
     * @param  non-empty-list<string>  $names  an empty list would leave that side open
     * @return self
     */
    public static function ofJournalTools(array $names): self
    {
        return self::from([
            'origin' => ToolOrigin::Journal,
            'journalTools' => $names,
        ]);
    }

    /**
     * The condition that holds for every tool of the journal.
     */
    public static function everyJournalTool(): self
    {
        return self::from(['origin' => ToolOrigin::Journal]);
    }

    /**
     * The condition that holds for these tools of a driver, by their full names.
     *
     * @param  non-empty-list<string>  $names
     * @return self
     */
    public static function ofDriverTools(array $names): self
    {
        return self::from([
            'origin' => ToolOrigin::Driver,
            'driverTools' => $names,
        ]);
    }

    // ----------[ Mutations ]----------

    /**
     * The condition for a tool whose field of the input begins with the prefix.
     */
    public function withInputBeginning(string $field, string $prefix): self
    {
        return clone ($this, [
            'inputField' => new Some($field),
            'inputPrefix' => new Some($prefix),
        ]);
    }

    /**
     * The condition for a tool whose field of the input begins with the prefix and ends with the suffix.
     */
    public function withInputBetween(string $field, string $prefix, string $suffix): self
    {
        return clone ($this->withInputBeginning($field, $prefix), ['inputSuffix' => new Some($suffix)]);
    }

    /**
     * The condition for a tool whose field of the input is one of the values.
     *
     * @param  string  $field
     * @param  non-empty-list<string>  $values
     * @return self
     */
    public function withInputAmong(string $field, array $values): self
    {
        return clone ($this, [
            'inputField' => new Some($field),
            'inputValues' => $values,
        ]);
    }

    /**
     * The condition for a tool that writes a file with one of the endings.
     *
     * @param  non-empty-list<string>  $endings  each with its dot
     * @return self
     */
    public function writingEndings(array $endings): self
    {
        return clone ($this, ['pathEndings' => $endings]);
    }

    /**
     * The condition for the tools of the driver alone.
     */
    public function ofDriver(): self
    {
        return clone ($this, ['origin' => ToolOrigin::Driver]);
    }

    /**
     * The condition without these tools of the journal.
     *
     * @param  list<string>  $names
     * @return self
     */
    public function exceptJournalTools(array $names): self
    {
        return clone ($this, ['exceptJournalTools' => $names]);
    }

    /**
     * The condition without a tool that only finds other tools.
     */
    public function exceptToolSearch(): self
    {
        return clone ($this, ['isToolSearchLeftOut' => true]);
    }

    /**
     * The condition without these tools of the journal when the field named for one holds exactly one of the values.
     *
     * @param  array<string, string>  $fields  the field of each tool, by its name
     * @param  list<string>  $values
     * @return self
     */
    public function exceptGiven(array $fields, array $values): self
    {
        return clone ($this, [
            'exceptToolsGiven' => $fields,
            'givenValues' => $values,
        ]);
    }

    /**
     * The condition for a tool of the journal that is given one of these ids, so the same tool passes for another record.
     *
     * @param  non-empty-list<string>  $ids  an empty list would leave that side open
     * @return self
     */
    public function onlyGiven(array $ids): self
    {
        return clone ($this, ['onlyGiven' => $ids]);
    }

    /**
     * The condition for a tool that changes a file outside all of the folders.
     *
     * @param  list<string>  $folders  from the root of the project
     * @return self
     */
    public function changingOutside(array $folders): self
    {
        return clone ($this, ['folders' => $folders]);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the condition holds for the tool of the call.
     */
    public function holdsFor(HookCall $call): bool
    {
        return $this->origin->includes($call)
            && $this->includesType($call->toolType)
            && $this->includesJournalTool($call)
            && $this->includesDriverTool($call)
            && $this->acceptsInput($call)
            && ! $this->isLeftOut($call)
            && ($this->onlyGiven === [] || array_any($this->onlyGiven, $call->isJournalToolWith(...)))
            && ($this->folders === [] || $this->fileOutsideIn($call)->isDefined())
            && ($this->pathEndings === [] || $this->writesEnding($call));
    }

    // ----------[ Getters ]----------

    /**
     * The first file the call changes that lies outside all of the folders; none when it changes no such file.
     *
     * @param  HookCall  $call
     * @return Option<string>
     */
    public function fileOutsideIn(HookCall $call): Option
    {
        return Option::fromValue(array_find($call->targetFiles, $this->isOutside(...)));
    }

    // ----------[ Internals ]----------

    /**
     * Whether the condition is about tools of the type.
     */
    private function includesType(ToolType $type): bool
    {
        return $this->types === [] || in_array($type, $this->types, true);
    }

    /**
     * Whether the condition names no tools of the journal, or the one of the call.
     */
    private function includesJournalTool(HookCall $call): bool
    {
        return $this->journalTools === [] || self::isNamedIn($call, $this->journalTools);
    }

    /**
     * Whether the condition names no tools of a driver, or the one of the call.
     */
    private function includesDriverTool(HookCall $call): bool
    {
        if ($this->driverTools === []) {
            return true;
        }

        return $call->toolName
            ->filterNot(JournalTool::isNamed(...))
            ->filter(in_array(?, $this->driverTools, true))
            ->isDefined();
    }

    /**
     * Whether the field of the input begins with the prefix or is one of the values; a condition without a field accepts
     * every input.
     */
    private function acceptsInput(HookCall $call): bool
    {
        if ($this->inputField->isEmpty()) {
            return $this->inputPrefix->isEmpty() && $this->inputValues === [];
        }

        return $this->inputField
            ->flatMap($call->inputText(...))
            ->filter($this->isListed(...))
            ->isDefined();
    }

    /**
     * Whether the value begins with the prefix, and ends with the suffix if there is one, or is one of the values.
     */
    private function isListed(string $value): bool
    {
        $begins = $this->inputPrefix
            ->filter(static fn (string $prefix): bool => strlen($prefix) > 0 && str_starts_with($value, $prefix))
            ->isDefined();

        $ends = $this->inputSuffix
            ->filter(static fn (string $suffix): bool => ! str_ends_with($value, $suffix))
            ->isEmpty();

        return ($begins && $ends) || in_array($value, $this->inputValues, true);
    }

    /**
     * Whether the call writes a file whose name has one of the endings.
     */
    private function writesEnding(HookCall $call): bool
    {
        return $call->toolType->is(ToolType::Write) && array_any($call->targetFiles, $this->hasEnding(...));
    }

    /**
     * Whether the name of the file has one of the endings, in any capitals and spellings.
     */
    private function hasEnding(string $file): bool
    {
        $name = ComparablePath::folded(basename($file));

        return array_any(
            $this->pathEndings,
            static fn (string $ending): bool => strlen($ending) > 0 && str_ends_with($name, ComparablePath::folded($ending)),
        );
    }

    /**
     * Whether the condition leaves the tool of the call out.
     */
    private function isLeftOut(HookCall $call): bool
    {
        return $this->leavesOutSearch($call)
            || self::isNamedIn($call, $this->exceptJournalTools)
            || $this->leavesOutGiven($call);
    }

    /**
     * Whether the call only finds other tools, and those are left out.
     */
    private function leavesOutSearch(HookCall $call): bool
    {
        return $this->isToolSearchLeftOut && $call->isToolSearch;
    }

    /**
     * Whether the call gives the value to a tool that is left out with it.
     */
    private function leavesOutGiven(HookCall $call): bool
    {
        foreach ($this->exceptToolsGiven as $tool => $field) {
            if (self::isNamedIn($call, [$tool])) {
                return array_any($this->givenValues, $call->isGivenAs($field, ?));
            }
        }

        return false;
    }

    /**
     * Whether the call is of a tool of the journal with one of the names.
     *
     * @param  HookCall  $call
     * @param  list<string>  $names
     * @return bool
     */
    private static function isNamedIn(HookCall $call, array $names): bool
    {
        return $call->toolName
            ->filter(JournalTool::isNamed(...))
            ->map(JournalTool::nameOf(...))
            ->filter(in_array(?, $names, true))
            ->isDefined();
    }

    /**
     * Whether the file lies in none of the folders.
     */
    private function isOutside(string $file): bool
    {
        return ! array_any($this->folders, static fn (string $folder): bool => str_starts_with($file, "{$folder}/"));
    }
}
