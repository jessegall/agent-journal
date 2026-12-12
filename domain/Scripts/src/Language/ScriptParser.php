<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Records\Attributes\DecodesAnyJson;
use App\Engine\States\Enums\HookType;
use Domain\Scripts\Language\Nodes\DispatchStatement;
use Domain\Scripts\Language\Nodes\IfStatement;
use Domain\Scripts\Language\Nodes\Operand;
use Domain\Scripts\Language\Nodes\RequireStatement;
use Domain\Scripts\Language\Nodes\RunStatement;
use Domain\Scripts\Language\Nodes\ScriptHandler;
use Domain\Scripts\Language\Nodes\Statement;
use Domain\Scripts\Language\Nodes\YieldStatement;

/**
 * Parses a script into its handlers: ON a trigger, its statements, END. A statement is IF (with ELSE) and END, YIELD,
 * REQUIRE, DISPATCH or RUN; a line starting with # is a comment.
 */
final class ScriptParser
{
    private const int NESTING_LIMIT = 4;

    private const int TEXT_LIMIT = 4096;

    private const string STOP = 'STOP';

    private const string EVENT = 'EVENT';

    /**
     * The trigger every hook reaches, whatever its moment.
     */
    public const string ANY_HOOK = 'NativeHookObserved';

    private const string DISPATCH_FORM = '~^([A-Za-z_][\w]*(?:\.[\w]+)*)\((.*)\)$~sD';

    /**
     * @var list<ScriptLine>
     */
    private array $lines = [];

    private int $position = 0;

    /**
     * The parsed script a source text writes.
     */
    public static function parse(string $source): ParsedScript
    {
        $parser = new self();
        $parser->lines = self::linesOf($source);
        $handlers = [];

        while (! $parser->isAtEnd()) {
            $handlers[] = $parser->handler();
        }

        return new ParsedScript($handlers);
    }

    /**
     * The event's or command's class a dotted path names, such as Domain.Core.Inboxes.Events.MessageCreated.
     */
    public static function classOf(string $path): string
    {
        return str_replace('.', '\\', $path);
    }

    /**
     * Parses an ON line with its statements and its END.
     */
    private function handler(): ScriptHandler
    {
        $line = $this->current();

        if ($this->isNotHandlerStart($line)) {
            throw ScriptSyntaxError::at($line->number, 'A handler begins with ON and a trigger.');
        }

        [$trigger, $isEvent] = $this->triggerOf($line);
        $this->position++;
        $statements = $this->body(0);
        $endLine = $this->consumeEndLine($line);

        return new ScriptHandler($trigger, $isEvent, $statements, $line->number, $endLine);
    }

    /**
     * The trigger an ON line names, and whether it is an event.
     *
     * @return array{string, bool}
     */
    private function triggerOf(ScriptLine $line): array
    {
        if ($line->operand === self::ANY_HOOK) {
            return [
                self::ANY_HOOK,
                false,
            ];
        }

        if ($line->operand === self::STOP) {
            return [
                HookType::StopRequested->name,
                false,
            ];
        }

        $event = preg_replace('~^'.self::EVENT.'\s+~', '', $line->operand, 1, $isEvent);

        if ($isEvent === 1) {
            return [
                self::classOf($event),
                true,
            ];
        }

        foreach (HookType::cases() as $hookType) {
            if ($this->isHookTypeOf($hookType, $line)) {
                return [
                    $hookType->name,
                    false,
                ];
            }
        }

        throw ScriptSyntaxError::at($line->number, "Unknown trigger {$line->operand}.");
    }

    /**
     * Parses statements until an END or ELSE line.
     *
     * @return list<Statement>
     */
    private function body(int $depth): array
    {
        $statements = [];

        while (! $this->isAtEnd() && ! in_array($this->current()->keyword, ['END', 'ELSE'], true)) {
            $statements[] = $this->statement($depth);
        }

        return $statements;
    }

    /**
     * Parses the statement on the current line.
     */
    private function statement(int $depth): Statement
    {
        $line = $this->current();
        $this->position++;

        return match ($line->keyword) {
            'IF' => $this->ifStatement($line, $depth + 1),
            'YIELD' => new YieldStatement($this->textOf($line), $line->number),
            'REQUIRE' => new RequireStatement(ConditionParser::parse($line->operand, $line->number), $line->operand, $line->number),
            'DISPATCH' => $this->dispatchOf($line),
            'RUN' => new RunStatement($this->keyOf($line), $line->number),
            default => throw ScriptSyntaxError::at($line->number, 'Expected a statement.'),
        };
    }

    /**
     * Parses an IF with its branches and its END.
     */
    private function ifStatement(ScriptLine $line, int $depth): IfStatement
    {
        if ($depth > self::NESTING_LIMIT) {
            throw ScriptSyntaxError::at($line->number, 'IF nests four deep at most.');
        }

        $condition = ConditionParser::parse($line->operand, $line->number);
        $then = $this->body($depth);
        $otherwise = [];

        if ($this->isAtElse()) {
            $this->position++;
            $otherwise = $this->body($depth);
        }

        $this->consumeEndLine($line);

        return new IfStatement($condition, $then, $otherwise, $line->number, $line->operand);
    }

    /**
     * The quoted text of a YIELD line.
     */
    #[DecodesAnyJson]
    private function textOf(ScriptLine $line): string
    {
        $isText = str_starts_with($line->operand, '"') && json_validate($line->operand);

        if (! $isText) {
            throw ScriptSyntaxError::at($line->number, 'YIELD takes one quoted text.');
        }

        $text = (string) json_decode($line->operand);

        if ($this->isTooLong($text)) {
            throw ScriptSyntaxError::at($line->number, 'A text holds 4096 characters at most.');
        }

        return $text;
    }

    /**
     * Parses a DISPATCH line with its command and named values.
     */
    private function dispatchOf(ScriptLine $line): DispatchStatement
    {
        $matched = preg_match(self::DISPATCH_FORM, $line->operand, $match);

        if ($matched !== 1) {
            throw ScriptSyntaxError::at($line->number, 'DISPATCH takes a command and its values in parentheses.');
        }

        $arguments = [];

        foreach (self::argumentsOf($match[2]) as $argument) {
            [$name, $value] = $this->namedValueOf($argument, $line);
            $arguments[$name] = $value;
        }

        return new DispatchStatement(self::classOf($match[1]), $arguments, $line->number);
    }

    /**
     * The name and operand of a value written as name: value.
     *
     * @return array{string, Operand}
     */
    private function namedValueOf(string $argument, ScriptLine $line): array
    {
        $matched = preg_match('~^\s*([A-Za-z_]\w*)\s*:\s*(.+?)\s*$~sD', $argument, $match);

        if ($matched !== 1) {
            throw ScriptSyntaxError::at($line->number, 'A value is written as name: value.');
        }

        return [
            $match[1],
            ConditionParser::operand($match[2], $line->number),
        ];
    }

    /**
     * The command key a RUN line names.
     */
    private function keyOf(ScriptLine $line): string
    {
        if ($this->isNotAKey($line)) {
            throw ScriptSyntaxError::at($line->number, 'RUN takes the key of a command.');
        }

        return $line->operand;
    }

    /**
     * Consumes the END line that closes the opening line, and gives its number.
     */
    private function consumeEndLine(ScriptLine $opening): int
    {
        if ($this->isMissingEnd()) {
            throw ScriptSyntaxError::at($opening->number, "{$opening->keyword} has no END.");
        }

        $end = $this->current()->number;
        $this->position++;

        return $end;
    }

    /**
     * The line being read.
     */
    private function current(): ScriptLine
    {
        return $this->lines[$this->position];
    }

    /**
     * Whether every line has been read.
     */
    private function isAtEnd(): bool
    {
        return $this->position >= count($this->lines);
    }

    /**
     * The arguments between DISPATCH's parentheses, split at the commas outside quotes.
     *
     * @return list<string>
     */
    private static function argumentsOf(string $text): array
    {
        if (self::isBlank($text)) {
            return [];
        }

        preg_match_all('~(?:"(?:[^"\\\\]|\\\\.)*"|[^,"])+~', $text, $matches);

        return $matches[0];
    }

    /**
     * The lines that hold code, each with its number.
     *
     * @return list<ScriptLine>
     */
    private static function linesOf(string $source): array
    {
        $lines = [];
        $sourceLines = preg_split('/\R/', $source) ?: [];

        foreach ($sourceLines as $index => $text) {
            $trimmed = trim($text);

            if (self::isContent($trimmed)) {
                $lines[] = ScriptLine::of($index + 1, $trimmed);
            }
        }

        return $lines;
    }

    /**
     * Whether the line does not begin a handler with a trigger.
     */
    private function isNotHandlerStart(ScriptLine $line): bool
    {
        return $line->keyword !== 'ON' || $line->operand === '';
    }

    /**
     * Whether the moment is the one the line names.
     */
    private function isHookTypeOf(HookType $hookType, ScriptLine $line): bool
    {
        return $hookType->name === $line->operand;
    }

    /**
     * Whether the next line is an ELSE.
     */
    private function isAtElse(): bool
    {
        return ! $this->isAtEnd() && $this->current()->keyword === 'ELSE';
    }

    /**
     * Whether the text is longer than a script text may be.
     */
    private function isTooLong(string $text): bool
    {
        return mb_strlen($text) > self::TEXT_LIMIT;
    }

    /**
     * Whether the operand is not a command key.
     */
    private function isNotAKey(ScriptLine $line): bool
    {
        return preg_match('~^[\w.:-]+$~D', $line->operand) !== 1;
    }

    /**
     * Whether the lines end or the next line is no plain END.
     */
    private function isMissingEnd(): bool
    {
        return $this->isAtEnd() || $this->current()->keyword !== 'END' || $this->current()->operand !== '';
    }

    /**
     * Whether the text is empty once trimmed.
     */
    private static function isBlank(string $text): bool
    {
        return trim($text) === '';
    }

    /**
     * Whether the line holds something besides a comment.
     *
     * @phpstan-assert-if-true !='' $trimmed
     *
     * @return bool
     */
    private static function isContent(string $trimmed): bool
    {
        return $trimmed !== '' && ! str_starts_with($trimmed, '#');
    }
}
