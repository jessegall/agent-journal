<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Exceptions;

use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use App\Deprecated\Support\Exceptions\Concerns\ThrowsLater;
use RuntimeException;

/**
 * @deprecated
 */
final class AgentNotAvailable extends RuntimeException implements CodedRefusal
{
    use RendersRefusal;

    /**
     * @use ThrowsLater<AgentNotAvailable>
     */
    use ThrowsLater;

    public static function forAgent(string $agentId): self
    {
        return new self("Agent {$agentId} does not exist or is retired.");
    }

    protected function status(): int
    {
        return 422;
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::InvalidInput;
    }
}
