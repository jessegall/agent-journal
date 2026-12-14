<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

/**
 * What a piece of a template needs when it stands in a component of its own.
 */
final readonly class PieceDraft
{
    /**
     * @param  TemplatePiece  $piece
     * @param  list<string>  $imports  the names of the script it uses that are imported
     * @param  array<string, ScriptType>  $values  the type of each value it reads
     * @param  array<string, ScriptType>  $models  the type of each value it also changes
     * @param  array<int, PieceListener>  $listeners  each listener it emits an event in, by the place of its attribute
     * @param  list<string>  $slots  the names of the slots of its file it holds
     * @param  array<string, ScriptDeclaration>  $declarations  the constants and functions only the piece uses, which move with it
     * @param  list<string>  $types  the types those name
     */
    public function __construct(
        public TemplatePiece $piece,
        public array $imports,
        public array $values,
        public array $models,
        public array $listeners,
        public array $slots,
        public array $declarations,
        public array $types,
    ) {}

    /**
     * The events it emits, each once.
     *
     * @return array<string, PieceListener>
     */
    public function events(): array
    {
        return array_column($this->listeners, null, 'event');
    }

    /**
     * How much the component is given and hands back.
     */
    public function weight(): int
    {
        return count($this->values) + count($this->models) + count($this->events());
    }
}
