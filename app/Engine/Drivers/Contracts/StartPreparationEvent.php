<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\Option;

/**
 * Something the start of an agent may wait for is ready, moved on or failed, such as its image or its folder.
 */
interface StartPreparationEvent extends BusMessage
{
    /**
     * The step of a start that waits for it; none while it is still being made.
     *
     * @return Option<StartStep>
     */
    public function preparedStep(): Option;

    /**
     * The actor whose start alone waits for it; none for what the starts of several can wait for.
     *
     * @return Option<string>
     */
    public function preparedFor(): Option;
}
