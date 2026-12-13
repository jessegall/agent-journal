<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Parsers;

use App\Engine\States\Enums\HookType;
use Domain\Scripts\Language\Grammar\Nodes\HandlerNode;
use Domain\Scripts\Language\Grammar\ParseCursor;
use Domain\Scripts\Language\Grammar\ScriptParser;

/**
 * Parses ON a trigger with its statements and its END.
 */
final readonly class HandlerParser
{
    /**
     * The trigger that stands for the moment an agent wants to stop.
     */
    private const string STOP = 'STOP';

    /**
     * Parses the handler at the cursor.
     */
    public function parse(ParseCursor $cursor): HandlerNode
    {
        $position = $cursor->here();

        $cursor->expect('ON', __('scripts.language.grammar.parsers.handler.begins_with_on'));

        $isEvent = $cursor->accept('EVENT');
        $trigger = $this->trigger($cursor, $isEvent);
        $statements = $cursor->statements();
        $endLine = $cursor->close('ON', $position);

        return new HandlerNode($trigger, $isEvent, $statements, $position, $endLine);
    }

    /**
     * The trigger the rest of the line names.
     */
    private function trigger(ParseCursor $cursor, bool $isEvent): string
    {
        if ($cursor->isAtLineEnd()) {
            $cursor->refuse(__('scripts.language.grammar.parsers.handler.begins_with_on'));
        }

        $name = $cursor->takeRestOfLine();

        if ($isEvent) {
            return ScriptParser::classOf($name);
        }

        return $this->hook($cursor, $name);
    }

    /**
     * The moment of a hook the name stands for, or the trigger of every hook.
     */
    private function hook(ParseCursor $cursor, string $name): string
    {
        if ($name === self::STOP) {
            return HookType::StopRequested->name;
        }

        $moments = array_column(HookType::cases(), 'name');

        if (! in_array($name, [ScriptParser::ANY_HOOK, ...$moments], true)) {
            $cursor->refuse(__('scripts.language.grammar.parsers.handler.hook.refuse', ['name' => $name]));
        }

        return $name;
    }
}
