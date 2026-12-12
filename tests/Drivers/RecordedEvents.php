<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Engine\Drivers\Contracts\DriverListener;
use App\Engine\Drivers\DriverExit;
use App\Engine\Drivers\DriverOutput;
use App\Engine\Drivers\Enums\DriverExitReason;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;

/**
 * What a test receives from a running program.
 */
final class RecordedEvents implements DriverListener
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

    public function hook(HookCall $call): HookResponse
    {
        return HookResponse::neutral();
    }

    public function ended(DriverExit $exit): void
    {
        $this->exits[] = $exit->reason;
    }
}
