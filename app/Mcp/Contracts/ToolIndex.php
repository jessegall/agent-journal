<?php

declare(strict_types=1);

namespace App\Mcp\Contracts;

use App\Engine\Options\Option;
use Laravel\Mcp\Server\Tool;

/**
 * Every tool of the journal by the name an agent calls it, with who declares it.
 */
interface ToolIndex
{
    /**
     * Who declares the engine's own tools.
     */
    public const string ENGINE = 'engine';

    /**
     * Every tool class, the engine's first and then each domain's in its own order.
     *
     * @return list<class-string<Tool>>
     */
    public function classes(): array;

    /**
     * The tool class an agent calls by the name; none for a name the journal does not know.
     *
     * @param  string  $name
     * @return Option<class-string<Tool>>
     */
    public function classNamed(string $name): Option;

    /**
     * Who declares the tool class: the engine, or the class of its domain.
     */
    public function ownerOf(string $class): string;
}
