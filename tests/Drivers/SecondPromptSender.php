<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Exceptions\PromptRefused;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\DriverOutput;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * Sends the run a second prompt at its first output, while the program still works, and keeps whether it was refused.
 */
final class SecondPromptSender extends EventRecorder
{
    /**
     * Whether the second prompt was refused.
     */
    public bool $isRefused = false;

    /**
     * @var Option<RunningDriver>
     */
    private Option $run;

    public function __construct()
    {
        $this->run = new None();
    }

    /**
     * Keeps the run the second prompt goes to.
     */
    public function follow(RunningDriver $run): void
    {
        $this->run = new Some($run);
    }

    /**
     * Sends the second prompt once.
     */
    #[Override]
    public function output(DriverOutput $output): void
    {
        $run = $this->run;

        $this->run = new None();

        try {
            $run->forAll(static fn (RunningDriver $run) => $run->send('Another prompt', PromptDelivery::unfollowed()));
        } catch (PromptRefused) {
            $this->isRefused = true;
        }
    }
}
