<?php

declare(strict_types=1);

namespace Domain\Delegation\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Contracts\DriverModel;
use Domain\Delegation\Data\DispatchAgentData;

/**
 * A dispatch that is asked for, with the model its child agent would run.
 */
final class PlannedDispatch extends JournalDto
{
    /**
     * @param  DispatchAgentData  $data
     * @param  DriverModel  $model
     * @param  bool  $isChosenModel  whether it is another than the model its profile names
     */
    public function __construct(
        public readonly DispatchAgentData $data,
        public readonly DriverModel $model,
        public readonly bool $isChosenModel,
    ) {}
}
