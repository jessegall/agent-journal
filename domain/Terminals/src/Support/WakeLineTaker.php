<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Contracts\KnownFrameReader;
use App\Engine\States\Enums\HookType;
use Domain\Terminals\Dto\DriverLine;
use Domain\Terminals\Menus\SettingsMenuReader;

/**
 * Takes the line that starts a turn of a driver once work waits for its agent.
 */
final readonly class WakeLineTaker
{
    public function __construct(
        private CommandBus $commands,
        private SettingsMenuReader $settings,
        private KnownFrameReader $frames,
    ) {}

    /**
     * The line that starts a turn now; none when nothing waits. The states of an agent are read only when one of them
     * can give it, as that locks its stack.
     *
     * @param  DriverRunContract  $run
     * @return Option<DriverLine>
     */
    public function takeFor(DriverRunContract $run): Option
    {
        if (! $this->frames->canAnswer($run->actorId, HookType::WakeRequested)) {
            return new None();
        }

        $call = HookCall::ofHookType(HookType::WakeRequested);
        $reply = $this->commands->dispatch(new ListenHookCommand($run->actorId, $call));

        foreach ($reply->context as $line) {
            return new Some(new DriverLine($line, $this->settings->deliveryMethodOf($run->id)));
        }

        return new None();
    }
}
