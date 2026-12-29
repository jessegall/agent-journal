<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

use App\Engine\Options\Option;
use App\Engine\Sessions;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Resources\DriverRunResource;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Keeps the run behind the current request in Laravel's context, hidden from the logs, so a job the request queues carries
 * it too.
 */
#[Scoped]
#[Bind(Sessions\CurrentRun::class)]
interface CurrentRun
{
    /**
     * Keeps the run as the one the current request came from.
     */
    public function enter(DriverRunResource $run): void;

    /**
     * What the run works for; none outside a run, and none while another actor than the run's acts.
     *
     * @return Option<string>
     */
    public function subject(): Option;

    /**
     * The run the current request came from; none outside a run, and none while another actor than the run's acts.
     *
     * @return Option<RunOrigin>
     */
    public function origin(): Option;
}
