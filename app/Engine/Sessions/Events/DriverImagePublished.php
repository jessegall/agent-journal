<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Drivers\Contracts\StartPreparationEvent;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * An image became the one of its key, which new starts take.
 */
final readonly class DriverImagePublished implements DriverImageEvent, StartPreparationEvent
{
    public function __construct(
        public string $imageId,
    ) {}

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
