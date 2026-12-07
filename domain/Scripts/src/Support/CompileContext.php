<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use App\Support\Reflection\DeclaredType;
use Domain\Scripts\Contracts\ScriptStatement;
use Domain\Scripts\Data\BooleanOperand;
use Domain\Scripts\Data\DispatchOperand;
use Domain\Scripts\Data\Instruction;
use Domain\Scripts\Data\NamedCommand;
use Domain\Scripts\Data\ScriptCondition;
use Domain\Scripts\Data\TextOperand;
use Domain\Scripts\Data\TriggerPolicy;
use Domain\Scripts\Dtos\BlockOperand;
use Domain\Scripts\Dtos\ParsedStatement;
use Domain\Scripts\Enums\DiagnosticCode;
use Domain\Scripts\Exceptions\ScriptSyntaxError;

final readonly class CompileContext
{
    /**
     * @param  array<string, NamedCommand>  $commands
     * @param  class-string|null  $input
     * @param  array<string, DeclaredType>  $fields
     */
    private function __construct(
        private ScriptKeywordRegistry $keywords,
        private ScriptObjectRegistry $objects,
        private ScriptGraph $graph,
        private array $commands,
        public TriggerPolicy $policy,
        public string $next,
        private ScriptDispatch $dispatch,
        private string|null $input,
        private string|null $inputName,
        private array $fields,
    ) {}

    /**
     * @param  array<string, NamedCommand>  $commands
     */
    public static function forHandler(
        ScriptKeywordRegistry $keywords,
        ScriptObjectRegistry $objects,
        ScriptGraph $graph,
        array $commands,
        TriggerPolicy $policy,
        ScriptDispatch $dispatch,
    ): self {
        return new self($keywords, $objects, $graph, $commands, $policy, $policy->fallthrough, $dispatch, null, null, []);
    }

    /**
     * @param  class-string  $input
     * @param  array<string, DeclaredType>  $fields
     */
    public function withInput(string $input, string $inputName, array $fields): self
    {
        return clone ($this, ['input' => $input, 'inputName' => $inputName, 'fields' => $fields]);
    }

    /**
     * @param  list<ParsedStatement>  $statements
     */
    public function compileBlock(array $statements): string
    {
        $next = $this->next;

        foreach (array_reverse($statements) as $statement) {
            $context = clone ($this, ['next' => $next]);
            $implementation = $this->keywords->statement($statement->keyword);
            $this->recordKeyword($statement, $implementation);
            $next = $this->graph->add($implementation->compile($statement, $context), $implementation->flow()->ports);
        }

        return $next;
    }

    public function command(ParsedStatement $statement): Instruction
    {
        $this->assertStopStatement($statement);
        $key = $statement->commandKey();

        if (! $this->hasCommand($key)) {
            throw ScriptSyntaxError::at(
                DiagnosticCode::UnknownCommand,
                $statement->operandSource,
                "Unknown command {$key}.",
            );
        }

        $command = $this->commands[$key];
        $this->graph->remember('command:'.$key, $command);

        return new Instruction($statement->keyword->token, $statement->source, $command, [
            'passed' => $this->next,
            'failure' => $this->policy->failure,
        ]);
    }

    public function check(ParsedStatement $statement): Instruction
    {
        $condition = $statement->operand;

        if (! $this->isScriptCondition($condition)) {
            throw self::invalidOperand($statement);
        }

        $this->assertCondition($statement, $condition);

        return new Instruction($statement->keyword->token, $statement->source, $condition, [
            'passed' => $this->next,
            'failure' => $this->policy->failure,
        ]);
    }

    public function branch(ParsedStatement $statement): Instruction
    {
        $block = $statement->operand;

        if (! $this->isBlockOperand($block)) {
            throw self::invalidOperand($statement);
        }

        $this->assertCondition($statement, $block->condition);

        return new Instruction($statement->keyword->token, $statement->source, $block->condition, [
            'true' => $this->compileBlock($block->whenTrue),
            'false' => $this->compileBlock($block->whenFalse),
            'failure' => $this->policy->failure,
        ]);
    }

    public function dispatch(ParsedStatement $statement): Instruction
    {
        $operand = $statement->operand;

        if ($this->hasNoDispatchInput($operand)) {
            throw self::invalidOperand($statement);
        }

        $this->dispatch->validate($operand, $this->input, $statement->operandSource);

        return new Instruction($statement->keyword->token, $statement->source, $operand, ['passed' => $this->next]);
    }

    public function yieldToActor(ParsedStatement $statement): Instruction
    {
        return $this->textInstruction($statement, ['returned' => $this->policy->returnToActor]);
    }

    /**
     * @param  array<string, string>  $successors
     */
    private function textInstruction(ParsedStatement $statement, array $successors): Instruction
    {
        $operand = $statement->operand;

        if (! $this->isTextOperand($operand)) {
            throw self::invalidOperand($statement);
        }

        return new Instruction($statement->keyword->token, $statement->source, $operand, $successors);
    }

    private function assertCondition(ParsedStatement $statement, ScriptCondition $condition): void
    {
        foreach ($condition->reads() as $read) {
            if ($read->isTriggerField()) {
                $this->assertTriggerField($statement, $read);

                continue;
            }

            $this->assertStopStatement($statement);
            $this->assertObjectMember($statement, $read);
        }
    }

    private function assertTriggerField(ParsedStatement $statement, BooleanOperand $read): void
    {
        $range = $statement->operandSource;

        if ($this->hasUnknownInputField($read)) {
            throw ScriptSyntaxError::at(DiagnosticCode::UnknownMember, $range, "Unknown field {$read->label()}.");
        }

        $type = $this->fields[$read->member];

        if ($read->comparison === null) {
            if ($this->isNotRequiredBoolean($type)) {
                throw ScriptSyntaxError::at(DiagnosticCode::NonBooleanMember, $range, 'Expected a boolean field.');
            }
        } elseif (! $type->accepts($read->comparison->literal)) {
            throw ScriptSyntaxError::at(
                DiagnosticCode::TypeMismatch,
                $range,
                "The field {$read->object}.{$read->member} expects {$type->text}.",
            );
        }

        $this->graph->remember("field:{$this->input}.{$read->member}", $type->text);
    }

    private function assertObjectMember(ParsedStatement $statement, BooleanOperand $condition): void
    {
        $found = $this->objects->find($condition->object);
        $range = $statement->operandSource;

        if ($found->isEmpty()) {
            throw ScriptSyntaxError::at(DiagnosticCode::UnknownObject, $range, 'Unknown script object.');
        }

        $object = $found->get();

        if (! $this->hasMember($object, $condition)) {
            throw ScriptSyntaxError::at(DiagnosticCode::UnknownMember, $range, 'Unknown boolean member.');
        }

        if (! $this->objects->isAvailable($object)) {
            throw ScriptSyntaxError::at(DiagnosticCode::UnavailableDefinition, $range, 'Script object unavailable.');
        }

        if ($this->hasNonBooleanComparison($condition)) {
            throw ScriptSyntaxError::at(DiagnosticCode::TypeMismatch, $range, 'The object member expects a boolean.');
        }

        $member = $object->members[$condition->member];

        $this->graph->remember("object:{$object->key}.{$member->name}", [$object->owner, $object->class, $member]);
    }

    private function assertStopStatement(ParsedStatement $statement): void
    {
        if ($this->input !== null) {
            throw ScriptSyntaxError::at(
                DiagnosticCode::InvalidForm,
                $statement->source,
                'Expected IF, CHECK, YIELD or DISPATCH in a typed handler.',
            );
        }
    }

    private function recordKeyword(ParsedStatement $statement, ScriptStatement $implementation): void
    {
        $keyword = $statement->keyword;
        $registered = $this->keywords->get($keyword->token);

        $this->graph->remember('keyword:'.$keyword->token, [
            $registered->owner,
            $keyword->form,
            $keyword->implementation,
            $keyword->effects,
            $implementation->flow(),
        ]);
    }

    private static function invalidOperand(ParsedStatement $statement): ScriptSyntaxError
    {
        return ScriptSyntaxError::at(DiagnosticCode::InvalidForm, $statement->operandSource, 'Invalid operand.');
    }

    /** @phpstan-assert-if-true ScriptCondition $condition */
    private function isScriptCondition(mixed $condition): bool
    {
        return $condition instanceof ScriptCondition;
    }

    /** @phpstan-assert-if-true BlockOperand $block */
    private function isBlockOperand(mixed $block): bool
    {
        return $block instanceof BlockOperand;
    }

    /** @phpstan-assert-if-true TextOperand $operand */
    private function isTextOperand(mixed $operand): bool
    {
        return $operand instanceof TextOperand;
    }

    private function hasCommand(string $key): bool
    {
        return isset($this->commands[$key]);
    }

    /**
     * @phpstan-assert-if-false !=null $this->input
     * @phpstan-assert-if-false =\Domain\Scripts\Data\DispatchOperand $operand
     */
    private function hasNoDispatchInput(
        \Domain\Scripts\Data\DispatchOperand|\Domain\Scripts\Data\ScriptCondition|\Domain\Scripts\Data\TextOperand|\Domain\Scripts\Dtos\BlockOperand|\Domain\Scripts\Dtos\CommandOperand $operand,
    ): bool
    {
        return $this->input === null || ! $operand instanceof DispatchOperand;
    }

    private function hasUnknownInputField(\Domain\Scripts\Data\BooleanOperand $read): bool
    {
        return $read->object !== $this->inputName || ! isset($this->fields[$read->member]);
    }

    private function isNotRequiredBoolean(\App\Support\Reflection\DeclaredType $type): bool
    {
        return ! $type->isNamedAs('bool') || $type->allowsNull;
    }

    private function hasMember(
        \Domain\Scripts\Dtos\ObjectDefinition $object,
        \Domain\Scripts\Data\BooleanOperand $condition,
    ): bool
    {
        return isset($object->members[$condition->member]);
    }

    private function hasNonBooleanComparison(\Domain\Scripts\Data\BooleanOperand $condition): bool
    {
        return $condition->comparison !== null && ! is_bool($condition->comparison->literal);
    }
}
