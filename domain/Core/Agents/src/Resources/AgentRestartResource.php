<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Resources;

use App\Engine\Data\JournalResource;

/**
 * The restart of an agent that dropped out, as it is sent out: its id alone.
 */
final class AgentRestartResource extends JournalResource
{
    public function __construct(public readonly string $id) {}
}
