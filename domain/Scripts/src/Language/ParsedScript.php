<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use Domain\Scripts\Language\Nodes\Handler;

/**
 * A script read into its handlers.
 */
final readonly class ParsedScript
{
    /**
     * @param  list<Handler>  $handlers
     */
    public function __construct(public array $handlers) {}

    /**
     * The handlers of one trigger, in the order they were written.
     *
     * @return list<Handler>
     */
    public function handlersOf(string $trigger): array
    {
        $handlers = [];

        foreach ($this->handlers as $handler) {
            if ($this->isForTrigger($handler, $trigger)) {
                $handlers[] = $handler;
            }
        }

        return $handlers;
    }

    /**
     * Whether the handler answers the trigger.
     */
    private function isForTrigger(Handler $handler, string $trigger): bool
    {
        return $handler->trigger === $trigger;
    }
}
