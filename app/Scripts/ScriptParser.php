<?php

declare(strict_types=1);

namespace App\Scripts;

use App\Profiles\Enums\DiagnosticCode;
use App\Profiles\Enums\KeywordCategory;
use App\Scripts\Data\BooleanOperand;
use App\Scripts\Data\TextOperand;
use App\Scripts\Dtos\BlockOperand;
use App\Scripts\Dtos\CommandOperand;
use App\Scripts\Dtos\ParsedHandler;
use App\Scripts\Dtos\ParsedStatement;
use App\Scripts\Dtos\ScriptKeywordDefinition;
use App\Scripts\Dtos\ScriptLine;
use App\Scripts\Exceptions\ScriptSyntaxError;
use App\Scripts\Keywords\ScriptTrigger;
use App\Shell\Enums\SyntaxForm;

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

            if (isset($handlers[$handler->trigger->token])) {
                throw ScriptSyntaxError::at(DiagnosticCode::DuplicateHandler, $line->source, 'Duplicate handler.');
            }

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

        $trigger = $this->keywords->find($line->operand);

        if ($trigger->isEmpty() || ! $trigger->get()->definition instanceof ScriptKeywordDefinition
            || $trigger->get()->definition->category !== KeywordCategory::Trigger) {
            throw ScriptSyntaxError::at(DiagnosticCode::UnknownTrigger, $line->operandSource, 'Unknown trigger.');
        }

        if (! $this->keywords->isAvailable($trigger->get())) {
            throw ScriptSyntaxError::at(
                DiagnosticCode::UnavailableDefinition,
                $line->operandSource,
                'The trigger is unavailable.',
            );
        }

        $cursor->advance();
        $statements = $this->body($cursor, 0);
        $this->end($cursor, $line);

        return new ParsedHandler($trigger->get()->definition, $line->source, $statements);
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
                SyntaxForm::Expression => $this->expression($line),
                SyntaxForm::CommandKey => $this->command($line),
                SyntaxForm::Text => $this->text($line),
                SyntaxForm::Dispatch => $this->dispatch->parse($line),
                default => throw self::formError($line, $keyword->form->value),
            };

            $statements[] = new ParsedStatement($keyword, $line->source, $line->operandSource, $operand);
        }

        return $statements;
    }

    /** @return class-string|null */
    private function typedInput(string $name): string|null
    {
        if (str_starts_with($name, 'EVENT ')) {
            return $this->catalogue->eventTriggers()[substr($name, 6)] ?? null;
        }

        return $this->catalogue->hooks()[$name] ?? null;
    }

    private function block(ScriptCursor $cursor, ScriptLine $line, int $depth): BlockOperand
    {
        if ($depth > self::NESTING_LIMIT) {
            throw ScriptSyntaxError::at(DiagnosticCode::NestingLimit, $line->source, 'At most four nested blocks.');
        }

        $condition = $this->expression($line);
        $whenTrue = $this->body($cursor, $depth);
        $whenFalse = [];

        if (! $cursor->isAtEnd() && $this->keyword($cursor->current())->form === SyntaxForm::ElseBlock) {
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

        if (! $word->definition instanceof ScriptKeywordDefinition || ! $this->keywords->isAvailable($word)) {
            throw ScriptSyntaxError::at(DiagnosticCode::UnavailableDefinition, $line->source, 'Keyword unavailable.');
        }

        return $word->definition;
    }

    private function expression(ScriptLine $line): BooleanOperand
    {
        if (preg_match('/^(?:(NOT)\h+)?([a-z][a-z0-9_]*)\.([a-zA-Z_]\w*)$/D', $line->operand, $parts) !== 1) {
            throw self::formError($line, 'object.member or NOT object.member');
        }

        return new BooleanOperand($parts[2], $parts[3], $parts[1] !== '');
    }

    private function command(ScriptLine $line): CommandOperand
    {
        if (preg_match('/^[a-z][a-z0-9.-]*$/D', $line->operand) !== 1) {
            throw self::formError($line, 'command key');
        }

        return new CommandOperand($line->operand);
    }

    private function text(ScriptLine $line): TextOperand
    {
        $literal = '~^"(?:[^"\\\\]|\\\\["\\\\])*"$~uD';

        if (strlen($line->operand) > self::TEXT_LIMIT || preg_match($literal, $line->operand) !== 1) {
            throw self::formError($line, 'quoted text');
        }

        return new TextOperand(strtr(substr($line->operand, 1, -1), ['\\"' => '"', '\\\\' => '\\']));
    }

    private static function assertNoOperand(ScriptLine $line): void
    {
        if ($line->operand !== '') {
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
}
