<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar;

use App\Engine\Scripting\ScriptNode;
use App\Engine\Scripting\ScriptRegistry;
use Domain\Scripts\Keywords\OnKeyword;
use Domain\Scripts\Language\Grammar\Nodes\ConditionNode;
use Domain\Scripts\Language\Grammar\Nodes\HandlerNode;
use Domain\Scripts\Language\Grammar\Nodes\OperandNode;
use Domain\Scripts\Language\Grammar\Parsers\ConditionParser;
use Domain\Scripts\Language\Grammar\Parsers\HandlerParser;
use Domain\Scripts\Language\Grammar\Parsers\OperandParser;
use Domain\Scripts\Language\Grammar\Parsers\StatementParser;
use Domain\Scripts\Language\Lexing\ScriptLexer;
use Domain\Scripts\Language\Lexing\ScriptSource;
use Domain\Scripts\Language\ParsedScript;
use Domain\Scripts\Language\ScriptNameResolver;
use Domain\Scripts\Language\ScriptSyntaxError;
use Illuminate\Container\Container;

/**
 * Parses a script into its handlers. It holds the parser of each part; the cursor travels through the tokens and takes from it
 * the part that is next.
 */
final readonly class ScriptParser
{
    private HandlerParser $handlers;

    private StatementParser $statements;

    private ConditionParser $conditions;

    private OperandParser $operands;

    private function __construct(private ScriptRegistry $registry)
    {
        $this->handlers = new HandlerParser();
        $this->statements = new StatementParser($registry);
        $this->conditions = new ConditionParser($registry);
        $this->operands = new OperandParser($registry);
    }

    /**
     * The parsed script a source text writes, read with the words and triggers the enabled domains add to the language.
     */
    public static function parse(string $text): ParsedScript
    {
        $registry = Container::getInstance()->make(ScriptRegistry::class);

        return new self($registry)->script(new ScriptSource($text));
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
     * Parses every line at the top of the script and every handler, then finds the trigger each handler names.
     */
    private function script(ScriptSource $source): ParsedScript
    {
        $tokens = new ScriptLexer()->lex($source);
        $cursor = new ParseCursor($this, $source, $tokens);
        $lines = [];
        $handlers = [];

        $cursor->skipLineBreaks();

        while (! $cursor->isAtEnd()) {
            if ($cursor->isAt(OnKeyword::words())) {
                $handlers = [
                    ...$handlers,
                    ...$this->handlerOrMistake($cursor),
                ];
            } else {
                $lines = [
                    ...$lines,
                    ...$this->lineOrMistake($cursor),
                ];
            }

            $cursor->skipLineBreaks();
        }

        $registry = $this->registry;

        $names = new ScriptNameResolver(
            $lines,
            $registry->triggers(),
            $registry->scopes(),
            $registry->commands(),
            $registry->pages(),
            $registry->enums(),
        );

        $resolved = array_map(static fn (HandlerNode $handler): HandlerNode => $handler->withTrigger($names->triggerOf($handler->triggerName)), $handlers);

        return new ParsedScript($resolved, $names, $lines, $cursor->mistakes(), $source->text);
    }

    /**
     * The handler at the cursor; none after a mistake, which is kept and the script read on from the next ON.
     *
     * @param  ParseCursor  $cursor
     * @return list<HandlerNode>
     */
    private function handlerOrMistake(ParseCursor $cursor): array
    {
        try {
            return [
                $this->handlers->parse($cursor),
            ];
        } catch (ScriptSyntaxError $mistake) {
            $cursor->keepMistake($mistake);

            $cursor->takeRestOfLine();

            while (! $cursor->isAtEnd() && ! $cursor->isAt(OnKeyword::words())) {
                $cursor->next();
            }

            return [];
        }
    }

    /**
     * The line at the top of the script at the cursor; none after a mistake, which is kept and the rest of its line skipped.
     *
     * @param  ParseCursor  $cursor
     * @return list<ScriptNode>
     */
    private function lineOrMistake(ParseCursor $cursor): array
    {
        try {
            return [
                $this->statements->parseTopLevel($cursor),
            ];
        } catch (ScriptSyntaxError $mistake) {
            $cursor->keepMistake($mistake);

            $cursor->takeRestOfLine();

            return [];
        }
    }
}
