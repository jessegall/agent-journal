<?php

declare(strict_types=1);

namespace App\Deprecated\Processes;

use App\Deprecated\Access\Dtos\ShellNode;
use App\Deprecated\Http\Dtos\Redirect;
use App\Deprecated\Processes\Data\PlanRedirect;
use App\Deprecated\Processes\Data\PlanStep;
use App\Deprecated\Processes\Data\PlanWord;
use App\Deprecated\Processes\Dtos\HereDocument;
use App\Deprecated\Processes\Dtos\ShellTree;
use App\Deprecated\Processes\Dtos\Word;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Processes\Exceptions\ExecutionPlanRefused;
use App\Deprecated\Shell\Enums\BuiltinCommand;
use App\Deprecated\Shell\Enums\NodeType;
use App\Deprecated\Shell\Enums\ParseOutcome;
use App\Deprecated\Shell\Enums\StepType;
use App\Deprecated\Shell\Enums\WordSegmentType;
use App\Deprecated\Support\Syntax\TreeParser;
use PhpOption\Option;
use App\Deprecated\Processes\SegmentNumberAllocator;

/**
 * Builds the steps of one execution plan from a syntax tree, numbering each shell context as it goes: a pipeline
 * member, subshell, background job, substitution or child shell gets a new one, the rest share their parent's.
 *
 * @deprecated
 */
final class PlanBuilder
{
    private const array SHELLS = [
        'sh' => ShellDialect::Sh,
        'bash' => ShellDialect::Bash,
        'zsh' => ShellDialect::Zsh,
    ];

    private int $contexts = 0;

    /**
     * @param  list<string>  $positional  $1, $2 ... of the shell this tree runs in
     * @param  array<int, string>  $operations  the operation of each test, check or build the line runs, by its node
     */
    public function __construct(
        private readonly ShellTree $tree,
        private readonly TreeParser $syntax,
        private readonly array $positional,
        private readonly SegmentNumberAllocator $numbers,
        private readonly array $operations,
        private readonly int $firstNode = 0,
    ) {}

    /**
     * @throws ExecutionPlanRefused
     */
    public function root(): PlanStep
    {
        return $this->step($this->tree->root, $this->contexts);
    }

    private function step(int $nodeId, int $context): PlanStep
    {
        $node = $this->tree->node($nodeId);
        $runnable = $this->runnableChildren($node);

        if ($this->isSingleCommandSequence($node, $runnable)) {
            return $this->step($runnable[0]->id, $context);
        }

        if (StepType::isControl($node->type)) {
            // A redirect of a group or subshell would apply to every step inside it; until the runner scopes it so,
            // the line is refused rather than run with the redirect dropped.
            if ($this->hasRedirects($node)) {
                throw ExecutionPlanRefused::unsupportedNode('redirect of a compound command', $node->id);
            }

            $control = StepType::ofControl($node->type);

            $children = array_map(
                fn (ShellNode $child) => $this->step(
                    $child->id,
                    $control->hasSeparateChildContexts() ? ++$this->contexts : $context,
                ),
                $runnable,
            );

            return PlanStep::from([
                'type' => $control,
                'node' => $this->firstNode + $node->id,
                'context' => $context,
                'children' => $children,
            ]);
        }

        if ($node->type !== NodeType::SimpleCommand) {
            throw ExecutionPlanRefused::unsupportedNode($node->type->value, $node->id);
        }

        return $this->command($node, $context);
    }

    private function command(ShellNode $node, int $context): PlanStep
    {
        $nodeChildren = $this->tree->children($node->id);

        $substitutionNodes = array_filter(
            $nodeChildren,
            fn (ShellNode $child) => in_array(
                $child->type,
                [NodeType::CommandSubstitution, NodeType::ProcessSubstitution],
                true,
            ),
        );

        $substitutions = array_values($substitutionNodes);

        foreach ($substitutions as $substitution) {
            if ($substitution->type === NodeType::ProcessSubstitution) {
                throw ExecutionPlanRefused::unsupportedNode('process substitution', $substitution->id);
            }
        }

        $children = array_map(fn (ShellNode $substitution) => $this->substitutionStep($substitution), $substitutions);

        $argv = array_map(fn (Word $word) => $this->planWord($word, $node, $substitutions), $node->words);

        $redirects = array_map(
            fn ($redirect) => PlanRedirect::from([
                'descriptor' => $redirect->descriptor,
                'type' => $redirect->type,
                'target' => $this->redirectTarget($redirect, $node, $substitutions),
            ]),
            $node->redirects,
        );

        $assignments = $this->assignments($node, $substitutions);
        $program = self::programOf($argv);

        if ($this->isShellProgram($program)) {
            return $this->shell($node, $context, $argv, $redirects, $children, self::SHELLS[basename($program)]);
        }

        $builtin = self::builtinOf($program);

        $type = $builtin !== null && ! self::printsToAFile($builtin, $redirects)
            ? StepType::Builtin
            : StepType::Command;

        $nodeId = $this->firstNode + $node->id;

        return PlanStep::from([
            'type' => $type,
            'node' => $nodeId,
            'context' => $context,
            'operation' => Option::fromArraysValue($this->operations, $nodeId)->getOrElse((string) $program),
            'argv' => $argv,
            'redirects' => $redirects,
            'assignments' => $assignments,
            'children' => $children,
        ]);
    }

    private static function builtinOf(string|null $program = null): BuiltinCommand|null
    {
        if ($program === null) {
            return null;
        }

        return BuiltinCommand::tryFrom($program);
    }

    /**
     * A literal sh -c, bash -c or zsh -c source lowered into a child shell: its first argument after the source is $0,
     * the rest are $1, $2 ...
     *
     * @param  list<PlanWord>  $argv
     * @param  list<PlanRedirect>  $redirects
     * @param  list<PlanStep>  $substitutions
     */
    private function shell(
        ShellNode $node,
        int $context,
        array $argv,
        array $redirects,
        array $substitutions,
        ShellDialect $dialect,
    ): PlanStep {
        $literals = array_map(fn (PlanWord $word) => $word->literal(), $argv);
        $source = $literals[2] ?? null;

        if ($this->hasInvalidShellArguments($literals, $source)) {
            throw ExecutionPlanRefused::unsupportedNode('shell without a literal -c source', $node->id);
        }

        $arguments = array_values(array_filter(array_slice($literals, 3), 'is_string'));
        $inner = $this->syntax->parse($source, $dialect);

        if ($inner->outcome !== ParseOutcome::Complete) {
            throw ExecutionPlanRefused::incomplete();
        }

        $first = $this->numbers->rangeFor(count($inner->nodes));

        $child = new self($inner, $this->syntax, array_slice($arguments, 1), $this->numbers, $this->operations, $first)
            ->root();

        $program = self::programOf($argv) ?? throw ExecutionPlanRefused::dynamicWord($node->id);

        return PlanStep::from([
            'type' => StepType::Shell,
            'node' => $this->firstNode + $node->id,
            'context' => $context,
            'operation' => $program,
            'argv' => $argv,
            'redirects' => $redirects,
            'children' => [...$substitutions, $child],
            'zero' => Option::fromArraysValue($arguments, 0)->getOrElse(''),
            'positional' => array_slice($arguments, 1),
        ]);
    }

    /**
     * @param  list<ShellNode>  $substitutions
     * @return array<string, PlanWord>
     */
    private function assignments(ShellNode $node, array $substitutions): array
    {
        $assignments = [];

        foreach ($this->tree->children($node->id) as $child) {
            if ($child->type !== NodeType::Assignment) {
                continue;
            }

            $word = $this->planWord($child->words[0], $node, $substitutions);
            $text = (string) $word->pieces[0];
            $name = strstr($text, '=', true);

            if ($name === false) {
                throw ExecutionPlanRefused::dynamicWord($child->id);
            }

            $assignments[$name] = new PlanWord([substr($text, strlen($name) + 1), ...array_slice($word->pieces, 1)]);
        }

        return $assignments;
    }

    /**
     * A word as its literal pieces and substitution references; a positional parameter is bound to its value, and any
     * other expansion can only be known when it runs.
     *
     * @param  list<ShellNode>  $substitutions
     */
    private function planWord(Word $word, ShellNode $node, array $substitutions): PlanWord
    {
        $pieces = [];

        foreach ($word->boundTo($this->positional)->segments as $segment) {
            if ($segment->type !== WordSegmentType::Expansion) {
                $pieces[] = $segment->text;

                continue;
            }

            $matching = array_filter(
                $substitutions,
                fn (ShellNode $candidate) => $candidate->range->start === $segment->range->start,
            );

            $substitution = array_values($matching);

            if ($this->hasNoSubstitutions($substitution)) {
                throw ExecutionPlanRefused::dynamicWord($node->id);
            }

            $pieces[] = $substitution[0]->id;
        }

        return new PlanWord($pieces);
    }

    /**
     * A quoted here-document's body, as written; an unquoted one would expand its $ and backquote words, which the
     * runner does not, so one holding them is refused rather than run unexpanded.
     */
    private function hereDocumentText(HereDocument $document, ShellNode $node): string
    {
        $body = substr($this->tree->source, $document->body->start, $document->body->end - $document->body->start);

        if ($this->hasExpandableBody($document, $body)) {
            throw ExecutionPlanRefused::unsupportedNode('here-document that expands words', $node->id);
        }

        return $body;
    }

    /**
     * @return list<ShellNode>
     */
    private function runnableChildren(ShellNode $node): array
    {
        $nodeChildren = $this->tree->children($node->id);

        $children = collect($nodeChildren)->reject(fn (ShellNode $child) => in_array(
            $child->type,
            [NodeType::Comment, NodeType::Redirect, NodeType::Assignment, NodeType::HereDocument],
            true,
        ))->all();

        return array_values($children);
    }

    /**
     * The step of a command substitution in its own context, with the steps of the commands inside it.
     */
    private function substitutionStep(ShellNode $substitution): PlanStep
    {
        $node = $this->firstNode + $substitution->id;
        $context = ++$this->contexts;
        $inner = $this->runnableChildren($substitution);
        $steps = array_map(fn (ShellNode $child) => $this->step($child->id, $this->contexts), $inner);

        return PlanStep::from([
            'type' => StepType::Substitution,
            'node' => $node,
            'context' => $context,
            'children' => $steps,
        ]);
    }

    /**
     * Whether an echo or printf writes to a file: it then runs as the program of that name, so its file is written
     * where its command runs.
     *
     * @param  list<PlanRedirect>  $redirects
     */
    private static function printsToAFile(BuiltinCommand $builtin, array $redirects): bool
    {
        return $builtin->printsWords() && $redirects !== [];
    }

    /**
     * The literal program a command's first word names; none for a command of assignments only or a computed name.
     *
     * @param  list<PlanWord>  $argv
     */
    private static function programOf(array $argv): string|null
    {
        if (! self::hasCommandArguments($argv)) {
            return null;
        }

        return $argv[0]->literal();
    }

    /**
     * A redirect's target as a word of the plan: a here document's text, or the word it names.
     *
     * @param  list<ShellNode>  $substitutions
     */
    private function redirectTarget(Redirect $redirect, ShellNode $node, array $substitutions): PlanWord
    {
        if ($this->hasHereDocument($redirect)) {
            $text = $this->hereDocumentText($redirect->target, $node);

            return new PlanWord([$text]);
        }

        return $this->planWord($redirect->target, $node, $substitutions);
    }

    private function hasRedirects(ShellNode $node): bool
    {
        return $node->redirects !== [];
    }

    /**
     * @param  array<array-key, mixed>  $argv
     *
     * @phpstan-assert-if-true !array{} $argv
     */
    private static function hasCommandArguments(array $argv): bool
    {
        return $argv !== [];
    }

    /** @param  array<array-key, mixed>  $runnable */
    private function isSingleCommandSequence(ShellNode $node, array $runnable): bool
    {
        return $node->type === NodeType::Sequence && count($runnable) === 1;
    }

    /** @phpstan-assert-if-true !=null $program */
    private function isShellProgram(string|null $program = null): bool
    {
        return $program !== null && array_key_exists(basename($program), self::SHELLS);
    }

    /**
     * @param  array<array-key, mixed>  $literals
     *
     * @phpstan-assert-if-false !=null $source
     */
    private function hasInvalidShellArguments(array $literals, string|null $source = null): bool
    {
        return array_search('-c', $literals, true) !== 1 || $source === null || in_array(null, $literals, true);
    }

    /**
     * @param  array<array-key, mixed>  $substitution
     *
     * @phpstan-assert-if-true array{} $substitution
     */
    private function hasNoSubstitutions(array $substitution): bool
    {
        return $substitution === [];
    }

    private function hasExpandableBody(HereDocument $document, string $body): bool
    {
        return ! $document->isQuoted && preg_match('/[$`]/', $body) === 1;
    }

    /** @phpstan-assert-if-true HereDocument $redirect->target */
    private function hasHereDocument(Redirect $redirect): bool
    {
        return $redirect->target instanceof HereDocument;
    }
}
