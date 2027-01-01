<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class ToolkitImageShowRequest extends ToolkitImageRequest
{
    /**
     * How many pages of the proposals the address asks for, at least one.
     */
    public function proposalPages(): int
    {
        return max(1, $this->integer('proposals', 1));
    }
}
