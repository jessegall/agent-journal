<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

/**
 * A proposal ended: an owner approved or refused it, or its plugin could not be loaded.
 */
final readonly class PluginProposalDecided implements PluginProposalEvent
{
    public function __construct(public string $proposalId, public string $proposerActorId) {}
}
