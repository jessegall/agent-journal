<?php

declare(strict_types=1);

namespace Domain\Toolkits\Events;

/**
 * A later change of the same agent took the place of a proposal that waited.
 */
final readonly class ToolkitImageProposalReplaced implements ToolkitImageProposalEvent
{
    public function __construct(public string $proposalId) {}
}
