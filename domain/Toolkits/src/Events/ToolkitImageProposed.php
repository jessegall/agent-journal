<?php

declare(strict_types=1);

namespace Domain\Toolkits\Events;

/**
 * An agent proposed a change to an image.
 */
final readonly class ToolkitImageProposed implements ToolkitImageProposalEvent
{
    public function __construct(public string $proposalId) {}
}
