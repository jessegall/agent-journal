<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Grammar\Nodes;

use App\Engine\Shell\Parsing\Dtos\CommandSegment;
use App\Engine\Shell\Parsing\Dtos\Redirect;
use App\Engine\Shell\Parsing\Enums\Join;

/**
 * One node of a parsed shell line.
 */
interface Node
{
    /**
     * The segments under this node in order, its last one joined to what follows by the join given.
     *
     * @param  Join  $after
     * @return list<CommandSegment>
     */
    public function segments(Join $after): array;

    /**
     * The redirects of the subshells and groups under this node, which apply to all of their segments.
     *
     * @return list<Redirect>
     */
    public function compoundRedirects(): array;

    /**
     * Whether everything under this node could be read.
     */
    public function isSupported(): bool;
}
