<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\ShellCall;
use App\Engine\Settings\Settings;
use App\Engine\Shell\Classifying\Contracts\CommandClassifier;
use App\Engine\Shell\Classifying\Dto\SegmentClassification;
use App\Engine\Shell\Classifying\Embedding\SegmentShape;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Events\ShellClassificationCreated;
use App\Engine\Shell\Parsing\Dto\CommandSegment;
use App\Engine\Shell\Parsing\Dto\ShellLine;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Parsing\ShellLineReader;
use App\Engine\Shell\Wrapping\LineWrapper;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Behaviours\ToolUseCountdown;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\ToolUseCounter;
use App\Engine\States\Enums\HookType;
use App\Engine\States\ShellLineRewrite;
use App\Mcp\Tools\LearnShellClassificationTool;
use Domain\Core\Actors\Models\Actor;
use Generator;
use Override;
use PhpOption\Option;

/**
 * Has each shell line an agent wants to run go through the segment wrapper, so every segment's start and stop reach
 * the journal, and has the agent classify the segments the journal could not, holding its tools after a few uses.
 */
#[State(Actor::class, 'agents.shell_line')]
final class ShellLineState extends ActorState implements ToolUseCounter
{
    /**
     * The tool uses before classifying.
     */
    public const string TOOL_USES_BEFORE_CLASSIFYING = 'agents.tool_uses_before_classifying';

    /**
     * The segments the agent ran that the journal could not classify, by their shape.
     *
     * @var array<string, string>
     */
    public array $unclassified = [];

    /**
     * The tools the agent used while a segment waited for its classification.
     */
    public int $toolUses = 0;

    /**
     * The segments of the running tool call announced to the agent once it finishes.
     *
     * @var list<string>
     */
    public array $unannounced = [];

    public function __construct(
        private readonly LineWrapper $wrapper,
        private readonly ShellLineReader $reader,
        private readonly CommandClassifier $classifier,
        private readonly SegmentShape $shapes,
        private readonly Settings $settings,
    ) {}

    /**
     * The countdown that holds the agent's tools while a segment waits for its classification.
     *
     * @return list<ToolUseCountdown>
     */
    #[Override]
    public function behaviours(): array
    {
        $limit = $this->settings->numberOf(self::TOOL_USES_BEFORE_CLASSIFYING);

        return [
            new ToolUseCountdown($this, $limit, $this->refusal()),
        ];
    }

    /**
     * Whether a segment the agent ran waits for its classification.
     */
    #[Override]
    public function isCounting(): bool
    {
        return $this->unclassified !== [];
    }

    /**
     * The tools the agent used while a segment waited for its classification.
     */
    #[Override]
    public function countedToolUses(): int
    {
        return $this->toolUses;
    }

    /**
     * Counts one more tool use while a segment waits for its classification.
     */
    #[Override]
    public function countToolUse(): void
    {
        $this->toolUses++;
    }

    // ----------[ Hooks ]----------

    /**
     * Rewrites a requested shell line so each segment that runs a program runs inside the wrapper, keeps those
     * segments, and keeps each segment the journal could not classify.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ShellLineRewrite|RecordShellSegmentsCommand>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): Generator
    {
        foreach ($call->shellCall as $shell) {
            $line = $this->reader->read($shell->command, ShellDialect::Bash);

            yield from $this->wrapped($shell, $line, $call->workingFolder());

            $this->keepUnclassified($line);
        }
    }

    /**
     * Has the agent classify each segment of the finished command the journal could not classify.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        $limit = $this->settings->numberOf(self::TOOL_USES_BEFORE_CLASSIFYING);
        $tool = LearnShellClassificationTool::NAME;

        foreach ($this->unannounced as $text) {
            yield new ContextLine(__('agents.states.shell_line.on_tool_finished.text', [
                'text' => $text,
                'tool' => $tool,
                'limit' => $limit,
            ]));
        }

        $this->unannounced = [];
    }

    // ----------[ Events ]----------

    /**
     * Forgets a segment once any agent classified its shape, and starts the count again once none waits.
     *
     * @param  ShellClassificationCreated  $event
     * @return iterable<never>
     */
    public function onShellClassificationCreated(ShellClassificationCreated $event): iterable
    {
        unset($this->unclassified[$event->shape]);

        if (! $this->isCounting()) {
            $this->toolUses = 0;
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Why the agent's tools are held: the commands that wait for their classification.
     */
    private function refusal(): string
    {
        $tool = LearnShellClassificationTool::NAME;
        $commands = implode(', ', array_map(self::quoted(...), array_values($this->unclassified)));

        return __('agents.states.shell_line.refusal', ['tool' => $tool, 'commands' => $commands]);
    }

    /**
     * A command written as code.
     */
    private static function quoted(string $command): string
    {
        return "`{$command}`";
    }

    /**
     * The rewrite of a shell call's line and the command that keeps its segments, their texts as read in the agent's
     * working folder; nothing when no segment is wrapped.
     *
     * @param  ShellCall  $shell
     * @param  ShellLine  $line
     * @param  Option<string>  $folder
     * @return Generator<mixed, ShellLineRewrite|RecordShellSegmentsCommand>
     */
    private function wrapped(ShellCall $shell, ShellLine $line, Option $folder): Generator
    {
        $wrapped = $this->wrapper->wrap($line);
        $segments = [];

        foreach ($wrapped->segments as $segment) {
            $segments[] = $segment->withoutFolders($folder);
        }

        if (! $wrapped->isWrapped()) {
            return;
        }

        yield new ShellLineRewrite($wrapped->source);

        yield new RecordShellSegmentsCommand(
            $this->actorId,
            $shell->toolCallId,
            $shell->command,
            $wrapped->source,
            $segments,
        );
    }

    /**
     * Keeps each segment of the line the journal could not classify.
     */
    private function keepUnclassified(ShellLine $line): void
    {
        $classification = $this->classifier->classify($line);

        foreach ($line->segments as $index => $segment) {
            $this->keepWhenUnknown($line, $segment, $classification->segments[$index]);
        }
    }

    /**
     * Keeps one segment the journal could not classify, to be announced when the tool finishes, unless it already
     * waits for its classification.
     */
    private function keepWhenUnknown(ShellLine $line, CommandSegment $segment, SegmentClassification $classified): void
    {
        $isUnknownToRules = ! $classified->isKnown() && array_all($classified->unresolved, self::isUnknownToRules(...));
        $text = $line->textOf($segment);
        $shape = $this->shapes->ofCommand($text);

        $isClassifiedOrQueued = ! $isUnknownToRules || array_key_exists($shape, $this->unclassified);

        if ($isClassifiedOrQueued) {
            return;
        }

        $this->unclassified[$shape] = $text;

        $this->unannounced[] = $text;
    }

    /**
     * Whether a reason only says the rules lack the program, subcommand or option.
     */
    private static function isUnknownToRules(UnresolvedReason $reason): bool
    {
        return $reason->isUnknownToRules();
    }
}
