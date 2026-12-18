<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Grammar;

use App\Engine\Options\Option;
use App\Engine\Parsing\SourceSpan;
use App\Engine\Shell\Parsing\Dto\Argument;
use App\Engine\Shell\Parsing\Dto\ArgumentValue;
use App\Engine\Shell\Parsing\Dto\CommandSegment;
use App\Engine\Shell\Parsing\Dto\Redirect;
use App\Engine\Shell\Parsing\Enums\Join;
use App\Engine\Shell\Parsing\Grammar\Nodes\CommandListNode;
use App\Engine\Shell\Parsing\Grammar\Nodes\SimpleCommandNode;

/**
 * A simple command while its parser reads it: its assignments, program, arguments and redirects so far.
 */
final class SimpleCommandDraft
{
    /**
     * The assignment.
     */
    private const string ASSIGNMENT = '/^[A-Za-z_][A-Za-z0-9_]*(\[[^\]]*\])?\+?=/';

    /**
     * @var list<Argument>
     */
    private array $assignments = [];

    /**
     * @var list<Argument>
     */
    private array $arguments = [];

    /**
     * @var list<Redirect>
     */
    private array $redirects = [];

    private int $end;

    public function __construct(private readonly int $start)
    {
        $this->end = $start;
    }

    /**
     * The offset the command starts at.
     */
    public function start(): int
    {
        return $this->start;
    }

    /**
     * Adds an argument: an assignment while no program is read, the program or one of its arguments after.
     */
    public function addArgument(Argument $argument): void
    {
        if ($this->isLeadingAssignment($argument)) {
            $this->assignments[] = $argument;
        } else {
            $this->arguments[] = $argument;
        }

        $this->end = $argument->span->end;
    }

    /**
     * Adds a redirect.
     */
    public function addRedirect(Redirect $redirect): void
    {
        $this->redirects[] = $redirect;

        $this->end = $redirect->span->end;
    }

    /**
     * Whether the program is the only argument read so far, with nothing before it, as in a function definition.
     */
    public function hasOnlyProgram(): bool
    {
        return count($this->arguments) === 1 && $this->assignments === [] && $this->redirects === [];
    }

    /**
     * Whether the last argument read is an assignment with nothing after its =, as before an array's (.
     */
    public function endsWithEmptyAssignment(): bool
    {
        $last = end($this->assignments);

        if ($this->hasNoTrailingAssignment($last)) {
            return false;
        }

        $withEquals = $last->literal()->filter(str_ends_with(?, '='));

        return $withEquals->isDefined() && $last->span->end === $this->end;
    }

    /**
     * The values of every argument that run commands.
     *
     * @return list<ArgumentValue>
     */
    public function substitutions(): array
    {
        $arguments = [
            ...$this->assignments,
            ...$this->arguments,
            ...$this->redirectArguments(),
        ];

        $substitutions = [];

        foreach ($arguments as $argument) {
            array_push($substitutions, ...$argument->substitutions());
        }

        return $substitutions;
    }

    /**
     * The simple command read, with the command lists of its substitutions.
     *
     * @param  list<CommandListNode>  $substitutions
     * @return SimpleCommandNode
     */
    public function command(array $substitutions): SimpleCommandNode
    {
        $span = new SourceSpan($this->start, $this->end);
        $program = Option::fromValue($this->arguments[0] ?? null);
        $arguments = array_slice($this->arguments, 1);

        $segment = CommandSegment::from([
            'span' => $span,
            'assignments' => $this->assignments,
            'program' => $program,
            'arguments' => $arguments,
            'redirects' => $this->redirects,
            'join' => Join::End,
        ]);

        return SimpleCommandNode::from(['segment' => $segment, 'substitutions' => $substitutions]);
    }

    /**
     * Whether the argument assigns a variable, NAME=value.
     */
    private function isAssignment(Argument $argument): bool
    {
        return Option::fromArraysValue($argument->values, 0)
            ->filterNot(static fn (ArgumentValue $first): bool => $first->type->isQuoting())
            ->flatMap(static fn (ArgumentValue $first): Option => $first->text)
            ->filter(self::isAssignmentText(...))
            ->isDefined();
    }

    /**
     * Whether a text starts with a variable name and =.
     */
    private static function isAssignmentText(string $text): bool
    {
        return preg_match(self::ASSIGNMENT, $text) === 1;
    }

    /**
     * The arguments of every redirect that may run commands.
     *
     * @return list<Argument>
     */
    private function redirectArguments(): array
    {
        $arguments = [];

        foreach ($this->redirects as $redirect) {
            array_push($arguments, ...$redirect->commandArguments());
        }

        return $arguments;
    }

    /**
     * Whether the argument assigns a variable before any program is read.
     *
     * @param  Argument  $argument
     *
     * @phpstan-assert-if-true =array{} $this->arguments
     *
     * @return bool
     */
    private function isLeadingAssignment(Argument $argument): bool
    {
        return $this->arguments === [] && $this->isAssignment($argument);
    }

    /**
     * Whether no assignment ends the arguments read so far.
     *
     * @param  mixed  $last
     *
     * @phpstan-assert-if-false !=false $last
     * @phpstan-assert-if-false =array{} $this->arguments
     *
     * @return bool
     */
    private function hasNoTrailingAssignment(mixed $last): bool
    {
        return $last === false || $this->arguments !== [];
    }
}
