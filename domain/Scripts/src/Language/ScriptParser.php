<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\States\Enums\HookMoment;
use Domain\Scripts\Language\Nodes\DispatchStatement;
use Domain\Scripts\Language\Nodes\Handler;
use Domain\Scripts\Language\Nodes\IfStatement;
use Domain\Scripts\Language\Nodes\Operand;
use Domain\Scripts\Language\Nodes\RequireStatement;
use Domain\Scripts\Language\Nodes\RunStatement;
use Domain\Scripts\Language\Nodes\Statement;
use Domain\Scripts\Language\Nodes\YieldStatement;

/**
 * Reads a script into its handlers: ON a trigger, its statements, END; a statement is IF (with ELSE) and its END,
 * YIELD, REQUIRE, DISPATCH or RUN; a line starting with # is a comment.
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
     * The event's or command's class a dotted path names, such as Domain.Inboxes.Events.MessageCreated.
     */
    public static function classOf(string $path): string
    {
        return str_replace('.', '\\', $path);
    }

    /**
     * Reads an ON line with its statements and its END.
     */
    private function handler(): Handler
    {
        $line = $this->current();

        if ($line->keyword !== 'ON' || $line->operand === '') {
            throw ScriptSyntaxError::at($line->number, 'A handler begins with ON and a trigger.');
        }

        [$trigger, $isEvent] = $this->triggerOf($line);
        $this->position++;
        $statements = $this->body(0);
        $this->end($line);

        return new Handler($trigger, $isEvent, $statements);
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
                HookMoment::StopRequested->name,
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

        foreach (HookMoment::cases() as $moment) {
            if ($moment->name === $line->operand) {
                return [
                    $moment->name,
                    false,
                ];
            }
        }

        throw ScriptSyntaxError::at($line->number, "Unknown trigger {$line->operand}.");
    }

    /**
     * Reads statements until an END or ELSE line.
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
     * Reads the statement on the current line.
     */
    private function statement(int $depth): Statement
    {
        $line = $this->current();
        $this->position++;

        return match ($line->keyword) {
            'IF' => $this->ifStatement($line, $depth + 1),
            'YIELD' => new YieldStatement($this->textOf($line)),
            'REQUIRE' => new RequireStatement(ConditionParser::parse($line->operand, $line->number), $line->operand),
            'DISPATCH' => $this->dispatchOf($line),
            'RUN' => new RunStatement($this->keyOf($line)),
            default => throw ScriptSyntaxError::at($line->number, 'Expected a statement.'),
        };
    }

    /**
     * Reads an IF with its branches and its END.
     */
    private function ifStatement(ScriptLine $line, int $depth): IfStatement
    {
        if ($depth > self::NESTING_LIMIT) {
            throw ScriptSyntaxError::at($line->number, 'IF nests four deep at most.');
        }

        $condition = ConditionParser::parse($line->operand, $line->number);
        $then = $this->body($depth);
        $otherwise = [];

        if (! $this->isAtEnd() && $this->current()->keyword === 'ELSE') {
            $this->position++;
            $otherwise = $this->body($depth);
        }

        $this->end($line);

        return new IfStatement($condition, $then, $otherwise);
    }

    /**
     * The quoted text of a YIELD line.
     */
    private function textOf(ScriptLine $line): string
    {
        $isText = str_starts_with($line->operand, '"') && json_validate($line->operand);

        if (! $isText) {
            throw ScriptSyntaxError::at($line->number, 'YIELD takes one quoted text.');
        }

        $text = (string) json_decode($line->operand);

        if (mb_strlen($text) > self::TEXT_LIMIT) {
            throw ScriptSyntaxError::at($line->number, 'A text holds 4096 characters at most.');
        }

        return $text;
    }

    /**
     * Reads a DISPATCH line with its command and named values.
     */
    private function dispatchOf(ScriptLine $line): DispatchStatement
    {
        if (preg_match(self::DISPATCH_FORM, $line->operand, $match) !== 1) {
            throw ScriptSyntaxError::at($line->number, 'DISPATCH takes a command and its values in parentheses.');
        }

        $arguments = [];

        foreach (self::argumentsOf($match[2]) as $argument) {
            [$name, $value] = $this->namedValueOf($argument, $line);
            $arguments[$name] = $value;
        }

        return new DispatchStatement(self::classOf($match[1]), $arguments);
    }

    /**
     * The name and operand of a value written as name: value.
     *
     * @return array{string, Operand}
     */
    private function namedValueOf(string $argument, ScriptLine $line): array
    {
        if (preg_match('~^\s*([A-Za-z_]\w*)\s*:\s*(.+?)\s*$~sD', $argument, $match) !== 1) {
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
        if (preg_match('~^[\w.:-]+$~D', $line->operand) !== 1) {
            throw ScriptSyntaxError::at($line->number, 'RUN takes the key of a command.');
        }

        return $line->operand;
    }

    /**
     * Moves past the END line of the opening line; fails when there is none.
     */
    private function end(ScriptLine $opening): void
    {
        if ($this->isAtEnd() || $this->current()->keyword !== 'END' || $this->current()->operand !== '') {
            throw ScriptSyntaxError::at($opening->number, "{$opening->keyword} has no END.");
        }

        $this->position++;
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
        if (trim($text) === '') {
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

        foreach (preg_split('/\R/', $source) ?: [] as $index => $text) {
            $trimmed = trim($text);

            if ($trimmed !== '' && ! str_starts_with($trimmed, '#')) {
                $lines[] = ScriptLine::of($index + 1, $trimmed);
            }
        }

        return $lines;
    }
}
