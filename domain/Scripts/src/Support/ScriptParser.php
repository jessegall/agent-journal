<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use App\Deprecated\Domains\ScriptCatalogue;
use Domain\Scripts\Data\TextOperand;
use Domain\Scripts\Dtos\BlockOperand;
use Domain\Scripts\Dtos\CommandOperand;
use Domain\Scripts\Dtos\ParsedHandler;
use Domain\Scripts\Dtos\ParsedStatement;
use Domain\Scripts\Dtos\ScriptKeywordDefinition;
use Domain\Scripts\Dtos\ScriptLine;
use Domain\Scripts\Enums\DiagnosticCode;
use Domain\Scripts\Enums\KeywordCategory;
use Domain\Scripts\Enums\SyntaxForm;
use Domain\Scripts\Exceptions\ScriptSyntaxError;
use Domain\Scripts\Support\Keywords\ScriptTrigger;

/**
 * @deprecated
 */
final readonly class ScriptParser
{
    private const int NESTING_LIMIT = 4;

    private const int TEXT_LIMIT = 4096;

    public function __construct(
        private ScriptKeywordRegistry $keywords,
        private ScriptCatalogue $catalogue,
        private ScriptDispatch $dispatch,
    ) {}

    /**
     * @param  list<ScriptLine>  $lines
     * @return list<ParsedHandler>
     */
    public function parse(array $lines): array
    {
        $cursor = new ScriptCursor($lines);
        $handlers = [];

        while (! $cursor->isAtEnd()) {
            $line = $cursor->current();
            $handler = $this->handler($cursor, $line);

            $this->assertAvailableTrigger($handlers, $handler, $line);
            $handlers[$handler->trigger->token] = $handler;
        }

        return array_values($handlers);
    }

    private function handler(ScriptCursor $cursor, ScriptLine $line): ParsedHandler
    {
        $opening = $this->keyword($line);

        if ($opening->form->isStatementBoundary()) {
            throw ScriptSyntaxError::at(DiagnosticCode::UnexpectedEnd, $line->source, 'Unexpected block ending.');
        }

        if ($opening->form !== SyntaxForm::Handler) {
            throw ScriptSyntaxError::at(
                DiagnosticCode::InvalidForm,
                $line->source,
                'A handler begins with ON and a trigger.',
                'ON STOP',
            );
        }

        $typed = $this->typedInput($line->operand);

        if ($typed !== null) {
            $cursor->advance();
            $statements = $this->body($cursor, 0);
            $this->end($cursor, $line);

            $definition = ScriptKeywordDefinition::trigger($line->operand, ScriptTrigger::class);

            return new ParsedHandler(
                $definition,
                $line->source,
                $statements,
                $typed,
            );
        }

        $trigger = $this->keywords->find($line->operand)->getOrElse(null);
        $definition = $trigger?->definition;
        $isTrigger = $trigger !== null && $this->isTriggerDefinition($definition);

        if (! $isTrigger) {
            throw ScriptSyntaxError::at(DiagnosticCode::UnknownTrigger, $line->operandSource, 'Unknown trigger.');
        }

        if (! $this->keywords->isAvailable($trigger)) {
            throw ScriptSyntaxError::at(
                DiagnosticCode::UnavailableDefinition,
                $line->operandSource,
                'The trigger is unavailable.',
            );
        }

        $cursor->advance();
        $statements = $this->body($cursor, 0);
        $this->end($cursor, $line);

        return new ParsedHandler($definition, $line->source, $statements);
    }

    /**
     * @return list<ParsedStatement>
     */
    private function body(ScriptCursor $cursor, int $depth): array
    {
        $statements = [];

        while (! $cursor->isAtEnd()) {
            $line = $cursor->current();
            $keyword = $this->keyword($line);

            if ($keyword->form->isStatementBoundary()) {
                return $statements;
            }

            if ($keyword->category !== KeywordCategory::Statement) {
                throw ScriptSyntaxError::at(DiagnosticCode::InvalidForm, $line->source, 'Expected a statement.');
            }

            $cursor->countStatement($line->source);
            $cursor->advance();

            $operand = match ($keyword->form) {
                SyntaxForm::Block => $this->block($cursor, $line, $depth + 1),
                SyntaxForm::Expression => ConditionParser::parse($line),
                SyntaxForm::CommandKey => $this->command($line),
                SyntaxForm::Text => $this->text($line),
                SyntaxForm::Dispatch => $this->dispatch->parse($line),
                default => throw self::formError($line, $keyword->form->value),
            };

            $statements[] = new ParsedStatement($keyword, $line->source, $line->operandSource, $operand);
        }

        return $statements;
    }

    /**
     * @return class-string|null
     */
    private function typedInput(string $name): string|null
    {
        if ($this->isEventName($name)) {
            return $this->catalogue->eventTriggers()[substr($name, 6)] ?? null;
        }

        return $this->catalogue->hooks()[$name] ?? null;
    }

    private function block(ScriptCursor $cursor, ScriptLine $line, int $depth): BlockOperand
    {
        if ($depth > self::NESTING_LIMIT) {
            throw ScriptSyntaxError::at(DiagnosticCode::NestingLimit, $line->source, 'At most four nested blocks.');
        }

        $condition = ConditionParser::parse($line);
        $whenTrue = $this->body($cursor, $depth);
        $whenFalse = [];

        if ($this->hasElseBlock($cursor)) {
            self::assertNoOperand($cursor->current());
            $cursor->advance();
            $whenFalse = $this->body($cursor, $depth);
        }

        $this->end($cursor, $line);

        return new BlockOperand($condition, $whenTrue, $whenFalse);
    }

    private function end(ScriptCursor $cursor, ScriptLine $opening): void
    {
        if ($cursor->isAtEnd()) {
            throw ScriptSyntaxError::at(DiagnosticCode::UnclosedBlock, $opening->source, 'Expected END.', 'END');
        }

        $line = $cursor->current();

        if ($this->keyword($line)->form !== SyntaxForm::EndBlock) {
            throw ScriptSyntaxError::at(DiagnosticCode::UnexpectedEnd, $line->source, 'Expected END.', 'END');
        }

        self::assertNoOperand($line);
        $cursor->advance();
    }

    private function keyword(ScriptLine $line): ScriptKeywordDefinition
    {
        $entry = $this->keywords->find($line->token);

        if ($entry->isEmpty()) {
            throw ScriptSyntaxError::at(DiagnosticCode::UnknownKeyword, $line->source, 'Unknown script keyword.');
        }

        $word = $entry->get();
        $definition = $word->definition;
        $isAvailable = $this->isKeywordDefinition($definition) && $this->keywords->isAvailable($word);

        if (! $isAvailable) {
            throw ScriptSyntaxError::at(DiagnosticCode::UnavailableDefinition, $line->source, 'Keyword unavailable.');
        }

        return $definition;
    }

    private function command(ScriptLine $line): CommandOperand
    {
        if ($this->hasValidOperand($line)) {
            throw self::formError($line, 'command key');
        }

        return new CommandOperand($line->operand);
    }

    private function text(ScriptLine $line): TextOperand
    {
        $literal = '~^"(?:[^"\\\\]|\\\\["\\\\])*"$~uD';

        if ($this->hasInvalidOperand($line, $literal)) {
            throw self::formError($line, 'quoted text');
        }

        return new TextOperand(strtr(substr($line->operand, 1, -1), ['\\"' => '"', '\\\\' => '\\']));
    }

    private static function assertNoOperand(ScriptLine $line): void
    {
        if (self::hasOperand($line)) {
            throw self::formError($line, $line->token);
        }
    }

    private static function formError(ScriptLine $line, string $expected): ScriptSyntaxError
    {
        return ScriptSyntaxError::at(
            DiagnosticCode::InvalidForm,
            $line->operandSource,
            'Invalid operand.',
            $expected,
        );
    }

    /** @param array<string, ParsedHandler> $handlers */
    private function assertAvailableTrigger(array $handlers, ParsedHandler $handler, ScriptLine $line): void
    {
        if ($this->hasTriggerHandler($handlers, $handler)) {
            throw ScriptSyntaxError::at(DiagnosticCode::DuplicateHandler, $line->source, 'Duplicate handler.');
        }
    }

    private function isEventName(string $name): bool
    {
        return str_starts_with($name, 'EVENT ');
    }

    private static function hasOperand(ScriptLine $line): bool
    {
        return $line->operand !== '';
    }

    private function hasValidOperand(ScriptLine $line): bool
    {
        return preg_match('/^[a-z][a-z0-9.-]*$/D', $line->operand) !== 1;
    }

    /** @param  array<array-key, mixed>  $handlers */
    private function hasTriggerHandler(array $handlers, ParsedHandler $handler): bool
    {
        return isset($handlers[$handler->trigger->token]);
    }

    /** @phpstan-assert-if-true =ScriptKeywordDefinition $definition */
    private function isTriggerDefinition(mixed $definition): bool
    {
        return $definition instanceof ScriptKeywordDefinition && $definition->category === KeywordCategory::Trigger;
    }

    private function hasElseBlock(ScriptCursor $cursor): bool
    {
        return ! $cursor->isAtEnd() && $this->keyword($cursor->current())->form === SyntaxForm::ElseBlock;
    }

    /** @phpstan-assert-if-true ScriptKeywordDefinition $definition */
    private function isKeywordDefinition(mixed $definition): bool
    {
        return $definition instanceof ScriptKeywordDefinition;
    }

    private function hasInvalidOperand(ScriptLine $line, string $literal): bool
    {
        return strlen($line->operand) > self::TEXT_LIMIT || preg_match($literal, $line->operand) !== 1;
    }
}
