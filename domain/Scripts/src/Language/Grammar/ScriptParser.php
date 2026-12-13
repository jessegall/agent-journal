<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar;

use App\Engine\Scripting\ScriptNode;
use App\Engine\Scripting\ScriptRegistry;
use Domain\Scripts\Language\Grammar\Nodes\ConditionNode;
use Domain\Scripts\Language\Grammar\Nodes\OperandNode;
use Domain\Scripts\Language\Grammar\Parsers\ConditionParser;
use Domain\Scripts\Language\Grammar\Parsers\HandlerParser;
use Domain\Scripts\Language\Grammar\Parsers\OperandParser;
use Domain\Scripts\Language\Grammar\Parsers\StatementParser;
use Domain\Scripts\Language\Lexing\ScriptLexer;
use Domain\Scripts\Language\Lexing\ScriptSource;
use Domain\Scripts\Language\ParsedScript;
use Illuminate\Container\Container;

/**
 * Parses a script into its handlers. It holds the parser of each part; the cursor travels through the tokens and asks it
 * for the part that is next.
 */
final readonly class ScriptParser
{
    /**
     * The trigger every hook reaches, whatever its moment.
     */
    public const string ANY_HOOK = 'NativeHookObserved';

    private HandlerParser $handlers;

    private StatementParser $statements;

    private ConditionParser $conditions;

    private OperandParser $operands;

    private function __construct(ScriptRegistry $keywords)
    {
        $this->handlers = new HandlerParser();
        $this->statements = new StatementParser($keywords);
        $this->conditions = new ConditionParser();
        $this->operands = new OperandParser();
    }

    /**
     * The parsed script a source text writes, read with the words the enabled domains add to the language.
     */
    public static function parse(string $text): ParsedScript
    {
        $keywords = Container::getInstance()->make(ScriptRegistry::class);

        return new self($keywords)->script(new ScriptSource($text));
    }

    /**
     * The event's or command's class a dotted path names, such as Domain.Core.Inboxes.Events.MessageCreated.
     */
    public static function classOf(string $path): string
    {
        return str_replace('.', '\\', $path);
    }

    /**
     * The statement at the cursor.
     */
    public function statement(ParseCursor $cursor): ScriptNode
    {
        return $this->statements->parse($cursor);
    }

    /**
     * The condition at the cursor.
     */
    public function condition(ParseCursor $cursor): ConditionNode
    {
        return $this->conditions->parse($cursor);
    }

    /**
     * The operand at the cursor.
     */
    public function operand(ParseCursor $cursor): OperandNode
    {
        return $this->operands->parse($cursor);
    }

    /**
     * Parses every handler of the script.
     */
    private function script(ScriptSource $source): ParsedScript
    {
        $tokens = new ScriptLexer()->lex($source);
        $cursor = new ParseCursor($this, $source, $tokens);
        $handlers = [];

        $cursor->skipLineBreaks();

        while (! $cursor->isAtEnd()) {
            $handlers[] = $this->handlers->parse($cursor);

            $cursor->skipLineBreaks();
        }

        return new ParsedScript($handlers);
    }
}
