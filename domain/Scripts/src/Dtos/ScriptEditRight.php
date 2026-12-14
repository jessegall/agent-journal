<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

/**
 * Whether the acting actor may change a script: always for a script of everybody, only for the right actor for a
 * script of a record.
 */
final readonly class ScriptEditRight
{
    public function __construct(public bool $isAllowed) {}
}
