<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Engine\Drivers\Contracts\DriverEvents;
use App\Engine\Drivers\DriverExit;
use App\Engine\Drivers\DriverOutput;
use App\Engine\Drivers\Enums\DriverExitReason;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookAnswer;
use App\Engine\Drivers\HookCall;

/**
 * What a test hears from a running program.
 */
final class HeardEvents implements DriverEvents
{
    /**
     * @var list<string>
     */
    public array $texts = [];

    /**
     * @var list<DriverOutputType>
     */
    public array $turnEnds = [];

    /**
     * @var list<DriverExitReason>
     */
    public array $exits = [];

    public function output(DriverOutput $output): void
    {
        if ($output->type === DriverOutputType::Text) {
            $this->texts[] = $output->text;

            return;
        }

        $this->turnEnds[] = $output->type;
        $this->texts[] = $output->text;
    }

    public function hook(HookCall $call): HookAnswer
    {
        return new HookAnswer(HookDecision::Neutral, '');
    }

    public function ended(DriverExit $exit): void
    {
        $this->exits[] = $exit->reason;
    }
}
