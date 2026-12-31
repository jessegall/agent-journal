<?php

declare(strict_types=1);

namespace App\Engine\States\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Enums\ToolRuleType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCast;

/**
 * A rule of a state for the next tool of its agent, given before the agent requests one.
 */
final class ToolRuleData extends JournalData
{
    /**
     * Stands in the text of a rule for the name of the tool of the journal the agent requests.
     */
    public const string TOOL_NAME = '<<tool>>';

    /**
     * Stands in the text of a rule for the first file the tool changes outside the folders of the condition.
     */
    public const string FILE = '<<file>>';

    /**
     * Stands in the text of a rule for the folder the agent stays in.
     */
    public const string FOLDER = '<<folder>>';

    /**
     * Stands in the text of a rule for the paths outside that folder.
     */
    public const string PATHS = '<<paths>>';

    /**
     * @param  ToolRuleType  $type
     * @param  ToolConditionData  $condition
     * @param  Option<string>  $text  why the tool is refused, or what the agent reads with it; none for a rule that says nothing
     * @param  Option<string>  $key  the name by which the state knows a text again once the agent has it
     * @param  Option<FolderReachData>  $reach  where the agent may go, for a rule that keeps it in its folder
     * @param  Option<LineRefusalsData>  $lineRefusals  why a shell line is refused, for a rule about one
     * @param  list<RefusedCommandData>  $refusedCommands
     * @param  list<string>  $allowedCommands  the only commands a line may run, such as git add
     * @param  Option<SharedRefusalData>  $shared  for a refusal told as one with those of other rules
     * @param  bool  $isContained  whether the agent works in its own container, for a rule about one that only reads
     */
    public function __construct(
        public readonly ToolRuleType $type,
        public readonly ToolConditionData $condition,
        public readonly Option $text = new None(),
        public readonly Option $key = new None(),
        #[WithCast(OptionCast::class, FolderReachData::class)]
        public readonly Option $reach = new None(),
        #[WithCast(OptionCast::class, LineRefusalsData::class)]
        public readonly Option $lineRefusals = new None(),
        #[DataCollectionOf(RefusedCommandData::class)]
        public readonly array $refusedCommands = [],
        public readonly array $allowedCommands = [],
        #[WithCast(OptionCast::class, SharedRefusalData::class)]
        public readonly Option $shared = new None(),
        public readonly bool $isContained = false,
    ) {}

    // ----------[ Constructors ]----------

    /**
     * The rule that lets the tools run, whatever the states below say.
     */
    public static function allow(ToolConditionData $condition): self
    {
        return new self(ToolRuleType::Allow, $condition);
    }

    /**
     * The rule that refuses the tools, with the reason.
     */
    public static function deny(ToolConditionData $condition, string $reason): self
    {
        return new self(ToolRuleType::Deny, $condition, new Some($reason));
    }

    /**
     * The rule that refuses the tools with the reason and a key, which comes back once the agent was told. Such a refusal
     * is answered at once, whatever PHP still has to handle.
     */
    public static function denyUntil(ToolConditionData $condition, string $reason, string $key): self
    {
        return new self(ToolRuleType::Deny, $condition, new Some($reason), new Some($key));
    }

    /**
     * The rule that refuses these tools of the journal, with the reason; no rule when there are none.
     *
     * @param  list<string>  $names
     * @param  string  $reason
     * @return list<self>
     */
    public static function denyJournalTools(array $names, string $reason): array
    {
        if ($names === []) {
            return [];
        }

        return [self::deny(ToolConditionData::ofJournalTools($names), $reason)];
    }

    /**
     * The rule that ends the turn at the next tool, with the reason.
     */
    public static function stop(string $reason): self
    {
        return new self(ToolRuleType::Stop, ToolConditionData::everyTool(), new Some($reason));
    }

    /**
     * The rule that gives the agent a text with its next tool.
     */
    public static function text(string $key, string $text): self
    {
        return new self(ToolRuleType::Text, ToolConditionData::everyTool(), new Some($text), new Some($key));
    }

    /**
     * The rule for the shell tool: its line has to be read, runs in the wrapper, and is refused for each reason with a text.
     */
    public static function shellLine(LineRefusalsData $refusals): self
    {
        return self::ofLine(ToolConditionData::ofTypes(ToolType::Shell), $refusals);
    }

    /**
     * The rule for the tools of the journal with these names, which start a command as a process.
     *
     * @param  non-empty-list<string>  $names
     * @param  LineRefusalsData  $refusals
     * @return self
     */
    public static function processLine(array $names, LineRefusalsData $refusals): self
    {
        return self::ofLine(ToolConditionData::ofJournalTools($names), $refusals);
    }

    /**
     * Refuses written commands in a shell line or process request. Scripts, aliases and implicit operands are unseen.
     *
     * @param  list<RefusedCommandData>  $commands
     * @return self
     */
    public static function refusedCommands(array $commands): self
    {
        return new self(ToolRuleType::RefusedCommands, ToolConditionData::everyTool(), refusedCommands: $commands);
    }

    /**
     * Refuses a shell line that runs anything but these commands, with the reason.
     *
     * @param  non-empty-list<string>  $commands  each as its program and first words, such as git commit
     * @param  string  $reason
     * @return self
     */
    public static function allowedCommands(array $commands, string $reason): self
    {
        return new self(
            ToolRuleType::AllowedCommands,
            ToolConditionData::ofTypes(ToolType::Shell),
            new Some($reason),
            allowedCommands: $commands,
        );
    }

    /**
     * The rule for a line of the shell, under the condition.
     */
    private static function ofLine(ToolConditionData $condition, LineRefusalsData $refusals): self
    {
        return new self(ToolRuleType::ShellLine, $condition, lineRefusals: new Some($refusals));
    }

    /**
     * The rule that keeps the agent in its folder: a tool that reaches something outside that is not open to it is refused
     * with the text. The program in Rust finds out what a tool reaches; here the state does that itself.
     */
    public static function staysInFolder(FolderReachData $reach, string $refusal): self
    {
        $reaching = ToolConditionData::ofTypes(ToolType::Shell, ToolType::Read, ToolType::Write);

        return new self(ToolRuleType::StaysInFolder, $reaching, new Some($refusal), reach: new Some($reach));
    }

    /**
     * The same rule for the tools of the journal with these names, which start a command as a process.
     *
     * @param  non-empty-list<string>  $names
     * @param  FolderReachData  $reach
     * @param  string  $refusal
     * @return self
     */
    public static function processStaysInFolder(array $names, FolderReachData $reach, string $refusal): self
    {
        $starting = ToolConditionData::ofJournalTools($names);

        return new self(ToolRuleType::StaysInFolder, $starting, new Some($refusal), reach: new Some($reach));
    }

    /**
     * The rule that refuses the tools that change a file outside the temporary folders, with the reason. The program in
     * Rust finds out what a tool changes; here the state does that itself.
     */
    public static function onlyReads(ToolConditionData $condition, string $reason, bool $isContained = false): self
    {
        return new self(ToolRuleType::OnlyReads, $condition, new Some($reason), isContained: $isContained);
    }

    /**
     * The rule that keeps writes in the reported working folder while the run's folder is being made ready.
     */
    public static function folderPending(string $reason): self
    {
        $reaching = ToolConditionData::ofTypes(ToolType::Shell, ToolType::Write);

        return new self(ToolRuleType::FolderPending, $reaching, new Some($reason));
    }

    // ----------[ Mutations ]----------

    /**
     * The same rule, its refusal told as one with those of the rules that share it.
     */
    public function sharing(SharedRefusalData $shared): self
    {
        return clone ($this, [
            'text' => new Some($shared->told()),
            'shared' => new Some($shared),
        ]);
    }

    /**
     * The same rule, refusing until the agent did what the shared refusal asks; the key comes back once it was told.
     * Such a refusal is answered at once, whatever PHP still has to handle.
     */
    public function heldUntil(string $key, SharedRefusalData $shared): self
    {
        $told = $shared->told();

        $commands = array_map(
            static fn (RefusedCommandData $command): RefusedCommandData => $command->heldUntil($key, $shared),
            $this->refusedCommands,
        );

        return clone ($this, [
            'text' => $this->type->is(ToolRuleType::Deny) ? new Some($told) : $this->text,
            'key' => new Some($key),
            'shared' => new Some($shared),
            'refusedCommands' => $commands,
        ]);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the rule is about the tool of the call.
     */
    public function appliesTo(HookCall $call): bool
    {
        return $this->condition->holdsFor($call);
    }

    // ----------[ Getters ]----------

    /**
     * The shared refusal of the rule for the call, with the names of its tool and its file filled in.
     *
     * @param  HookCall  $call
     * @return Option<SharedRefusalData>
     */
    public function sharedFor(HookCall $call): Option
    {
        return $this->shared->map(fn (SharedRefusalData $shared): SharedRefusalData => $shared->naming($this->namesIn($call)));
    }

    /**
     * The text of the rule for the call, with the names of its tool and its file filled in; none for a rule without one.
     *
     * @param  HookCall  $call
     * @return Option<string>
     */
    public function textFor(HookCall $call): Option
    {
        return $this->text->map(strtr(?, $this->namesIn($call)));
    }

    // ----------[ Internals ]----------

    /**
     * What stands for each placeholder in a text of the rule, for the call.
     *
     * @param  HookCall  $call
     * @return array<string, string>
     */
    private function namesIn(HookCall $call): array
    {
        $names = [];

        foreach ($call->toolName->map(JournalTool::nameOf(...)) as $tool) {
            $names[self::TOOL_NAME] = $tool;
        }

        foreach ($this->condition->fileOutsideIn($call) as $file) {
            $names[self::FILE] = $file;
        }

        return $names;
    }
}
