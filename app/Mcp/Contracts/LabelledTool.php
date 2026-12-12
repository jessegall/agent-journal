<?php

declare(strict_types=1);

namespace App\Mcp\Contracts;

/**
 * A journal tool that says what it did in words of its own, where its name does not read well, such as Searched the
 * journal.
 */
interface LabelledTool
{
    /**
     * What a call of the tool did, such as Wrote a message.
     */
    public function label(): string;
}
