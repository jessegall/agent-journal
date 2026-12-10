<?php

declare(strict_types=1);

namespace App\Actors\Contracts;

use App\Actors\Exceptions\AgentTextUnknown;
use App\Actors\Exceptions\AgentTextValuesMismatch;
use App\Agents\Dtos\AgentText;

/**
 * Writes agent texts out in words, where a text reaches an agent's context.
 *
 * @deprecated
 */
interface AgentTextRenderer
{
    /**
     * The text in the agent's words, its placeholders filled; a bare key is a text with no values. An unknown key or a
     * value missing or left over fails.
     *
     * @throws AgentTextUnknown
     * @throws AgentTextValuesMismatch
     */
    public function render(AgentText|string $text): string;
}
