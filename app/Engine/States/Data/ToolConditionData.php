<?php

declare(strict_types=1);

namespace App\Engine\States\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
use App\Engine\Options\Option;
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
     * @param  list<string>  $onlyGiven  it holds only when a tool of the journal is given one of these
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
        public readonly array $onlyGiven = [],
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

    // ----------[ Mutations ]----------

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
            && ! $this->isLeftOut($call)
            && ($this->onlyGiven === [] || array_any($this->onlyGiven, $call->isJournalToolWith(...)))
            && ($this->folders === [] || $this->fileOutsideIn($call)->isDefined());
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
