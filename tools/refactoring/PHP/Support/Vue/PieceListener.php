<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

/**
 * A listener of a moved piece: what the component emits in its place, and what the file it came from does with that.
 */
final readonly class PieceListener
{
    /**
     * @param  string  $event  the event the component emits
     * @param  list<ScriptType>  $types  what the event hands on
     * @param  string  $written  the code of the listener inside the component
     * @param  string  $handler  the code of the listener on the component's tag
     */
    public function __construct(
        public string $event,
        public array $types,
        public string $written,
        public string $handler,
    ) {}
}
