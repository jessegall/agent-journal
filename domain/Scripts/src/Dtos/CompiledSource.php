<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\ScriptSource;
use Spatie\LaravelData\Dto;

/**
 * The script an activated profile revision runs: the source it was written in and what it compiled to. A revision
 * without a script runs the empty one, which handles nothing.
 *
 * @deprecated
 */
final class CompiledSource extends Dto
{
    public function __construct(public readonly ScriptSource $source, public readonly CompiledScript $compiled) {}

    /**
     * The script of a revision that has none: no source, no handlers.
     */
    public static function empty(): self
    {
        $source = ScriptSource::none();
        $compiled = CompiledScript::none();

        return new self($source, $compiled);
    }

    /**
     * Whether the script answers the trigger, such as STOP, with a handler of its own.
     */
    public function handles(string $trigger): bool
    {
        return array_key_exists($trigger, $this->compiled->handlers);
    }
}
