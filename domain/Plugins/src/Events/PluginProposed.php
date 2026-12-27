<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

/**
 * An agent proposed to install or update a plugin.
 */
final readonly class PluginProposed implements PluginProposalEvent
{
    public function __construct(public string $proposalId, public string $proposerActorId) {}
}
