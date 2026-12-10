<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use App\Deprecated\Processes\Dtos\ShellTree;
use App\Deprecated\Processes\Exceptions\StartProcessRefused;
use App\Deprecated\Shell\Enums\StepType;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use App\Deprecated\Processes\Data\PlanStep;
use App\Deprecated\Processes\Data\PlanWord;

/**
 * What a known, completely read command line runs, lowered from its syntax tree: the
 * root step and the digest of the tree it came from. Every node is planned before the first side effect, and no step
 * holds a reassembled shell string.
 *
 * @deprecated
 */
final class ExecutionPlan extends Data
{
    public function __construct(
        public readonly PlanStep $root,
        #[MapName('tree_digest')]
        public readonly string $treeDigest,
        public readonly string|null $line = null,
    ) {}

    /**
     * A started process's plan: its line as given, run by the line's own shell with -c, never lowered into steps.
     */
    public static function ofLine(ShellTree $tree): self
    {
        $shell = $tree->dialect->value;

        $argv = [
            new PlanWord([$shell]),
            new PlanWord(['-c']),
            new PlanWord([$tree->source]),
        ];

        $treeDigest = hash('sha256', $shell."\x00".$tree->source);

        return new self(new PlanStep(StepType::Command, $tree->root, 0, $shell, $argv), $treeDigest, $tree->source);
    }

    /**
     * The line the plan runs as its user wrote it: a started process's own line, or a lowered plan's simple commands
     * joined with ;.
     */
    public function shownLine(): string
    {
        if ($this->line !== null) {
            return $this->line;
        }

        $commands = array_filter($this->steps(), self::isSimpleCommand(...));

        $words = array_map(self::wordsOf(...), $commands);

        return implode(' ; ', $words);
    }

    /**
     * The digest of the whole lowered plan in its canonical form, steps, words, redirects and bindings with the tree's
     * own digest, which the journal stores at admission and a fetch computes again before anything starts.
     */
    public function canonicalDigest(): string
    {
        return hash('sha256', 'execution-plan-1'."\0".json_encode($this->toArray(), JSON_THROW_ON_ERROR));
    }

    /**
     * @return list<PlanStep>
     */
    public function steps(): array
    {
        return $this->root->flatten();
    }

    /**
     * Whether the plan's only action starts a child in the background, so its root ends with zero whatever the child
     * does later: its success says only that the requested plan finished.
     */
    public function startsOnlyInBackground(): bool
    {
        $actions = $this->actions();

        return count($actions) === 1 && $actions[0]->type === StepType::Background;
    }

    /**
     * The plan's one simple command, which a watched run executes itself with no shell around it: no list, pipe,
     * redirect, assignment, substitution or builtin.
     *
     * @throws StartProcessRefused
     */
    public function watchedCommand(): PlanStep
    {
        $actions = $this->actions();

        if ($this->hasNoSingleSimpleCommand($actions)) {
            throw StartProcessRefused::notOneCommand();
        }

        return $actions[0];
    }

    /**
     * The steps the plan runs at its top, looking through one sequence or group around them.
     *
     * @return list<PlanStep>
     */
    private function actions(): array
    {
        if ($this->hasListRoot()) {
            return $this->root->children;
        }

        return [$this->root];
    }

    private static function isSimpleCommand(PlanStep $step): bool
    {
        return $step->isSimpleCommand();
    }

    private static function wordsOf(PlanStep $step): string
    {
        return implode(' ', array_map(self::textOf(...), $step->argv));
    }

    private static function textOf(PlanWord $word): string
    {
        return $word->textWith([]);
    }

    private function hasListRoot(): bool
    {
        return in_array($this->root->type, [StepType::Sequence, StepType::Group], true);
    }

    /** @param  array<array-key, mixed>  $actions */
    private function hasNoSingleSimpleCommand(array $actions): bool
    {
        return count($actions) !== 1 || ! $actions[0]->isSimpleCommand();
    }
}
