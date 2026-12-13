<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Scripting\RegisteredTrigger;
use App\Engine\States\Enums\HookType;
use Domain\Scripts\Language\Grammar\Nodes\HandlerNode;
use PhpOption\Option;

/**
 * A script read into its handlers, with the resolver of the names it writes.
 */
final readonly class ParsedScript
{
    /**
     * @param  list<HandlerNode>  $handlers
     */
    public function __construct(public array $handlers, public ScriptNameResolver $names) {}

    /**
     * The handlers that wait for the source, in the order they were written.
     *
     * @return list<HandlerNode>
     */
    public function handlersOf(string|HookType $source): array
    {
        $handlers = array_filter($this->handlers, static fn (HandlerNode $handler): bool => $handler->isFor($source));

        return array_values($handlers);
    }

    /**
     * The trigger of the source the script waits for; none when no handler waits for it.
     *
     * @return Option<RegisteredTrigger>
     */
    public function triggerOf(string|HookType $source): Option
    {
        $handler = Option::fromValue($this->handlersOf($source)[0] ?? null);

        return $handler->flatMap(static fn (HandlerNode $found): Option => $found->trigger);
    }
}
