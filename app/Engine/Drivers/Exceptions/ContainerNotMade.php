<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Exceptions;

use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Override;
use Throwable;

/**
 * The refusal of a turn while Docker is too busy to make the agent's container; the start is tried again a while later.
 */
final class ContainerNotMade extends StartNotReady
{
    /**
     * How long a Docker that makes many containers at once is given, in seconds.
     */
    private const int SECONDS_UNTIL_READY = 90;

    /**
     * What becomes of a start that Docker failed: this refusal when it did not answer in time or was not done with an
     * earlier container, and else the failure itself.
     */
    public static function after(ConnectionException|RequestException $failure): Throwable
    {
        $isLasting = $failure instanceof RequestException && ! $failure->response->conflict()
            && ! $failure->response->serverError();

        if ($isLasting) {
            return $failure;
        }

        return new self('driver.container_not_made', __('core.engine.drivers.container_not_made'), previous: $failure);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function secondsUntilReady(): Option
    {
        return new Some(self::SECONDS_UNTIL_READY);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function step(): StartStep
    {
        return StartStep::MakeContainer;
    }
}
