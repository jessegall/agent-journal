<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Options\Option;
use Laravel\Mcp\Server\Tool;

/**
 * Every tool of the journal by the name an agent calls it.
 */
interface ToolIndex
{
    /**
     * Every tool class: the journal's own first and then each domain's in its own order.
     *
     * @return list<class-string<Tool>>
     */
    public function classes(): array;

    /**
     * The tools the domains add for the signed-in actor, which have no class of their own. One with the name of another
     * tool is left out.
     *
     * @return list<Tool>
     */
    public function added(): array;

    /**
     * The tool class an agent calls by the name; none for a name the journal does not know.
     *
     * @param  string  $name
     * @return Option<class-string<Tool>>
     */
    public function classNamed(string $name): Option;

    /**
     * The names of every tool, sorted.
     *
     * @return list<string>
     */
    public function names(): array;

    /**
     * The names of enabled tools marked with the given attribute.
     *
     * @param  class-string  $attribute
     * @return list<string>
     */
    public function namesWith(string $attribute): array;
}
