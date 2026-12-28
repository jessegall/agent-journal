<?php

declare(strict_types=1);

namespace Domain\Toolkits\Events;

use App\Engine\Drivers\Contracts\StartPreparationEvent;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Enums\BuildStatus;
use Override;

/**
 * A build was queued, claimed, checked, moved on or finished, at its version and status.
 */
final readonly class ToolkitBuildChanged implements StartPreparationEvent, ToolkitBuildEvent
{
    public function __construct(public string $buildId, public int $version, public BuildStatus $status) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function preparedStep(): Option
    {
        return Option::when(! $this->status->isRunning(), static fn (): StartStep => StartStep::BuildImage);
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
