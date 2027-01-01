<?php

declare(strict_types=1);

namespace Domain\Toolkits\Events;

use App\Engine\Drivers\Contracts\StartPreparationEvent;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * A user approved or refused a proposed change to an image.
 */
final readonly class ToolkitImageProposalDecided implements StartPreparationEvent, ToolkitImageProposalEvent
{
    public function __construct(public string $proposalId, public string $proposerActorId) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function preparedStep(): Option
    {
        return new Some(StartStep::BuildImage);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function preparedFor(): Option
    {
        return new None();
    }
}
