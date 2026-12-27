<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

/**
 * The release a proposal is about is there to review.
 */
final readonly class PluginProposalLoaded implements PluginProposalEvent
{
    public function __construct(public string $proposalId) {}
}
