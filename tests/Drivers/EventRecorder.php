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
use Override;

/**
 * What a test receives from a running program.
 */
final class EventRecorder implements DriverListener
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
     * The tokens each report gave, in order.
     *
     * @var list<int>
     */
    public array $tokens = [];

    /**
     * @var list<DriverExitReason>
     */
    public array $exits = [];

    #[Override]
    public function output(DriverOutput $output): void
    {
        if ($output->type->is(DriverOutputType::Text)) {
            $this->texts[] = $output->text;

            return;
        }

        $this->turnEnds[] = $output->type;

        $this->texts[] = $output->text;
    }

    #[Override]
    public function addTokens(int $tokens): void
    {
        $this->tokens[] = $tokens;
    }

    #[Override]
    public function hook(HookCall $call): HookResponse
    {
        return HookResponse::neutral();
    }

    #[Override]
    public function ended(DriverExit $exit): void
    {
        $this->exits[] = $exit->reason;
    }
}
