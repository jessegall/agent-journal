<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Unparsed;

use App\Agents\Dtos\AgentText;

/**
 * A shell option statement to read as a simple command, with the reason it is not supported.
 *
 * @deprecated
 */
final readonly class UnparsedOptionStatement
{
    public function __construct(public UnparsedCommand $toParse, public AgentText $reason) {}
}
