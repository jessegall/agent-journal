<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\RelayDriver;
use App\Engine\Drivers\Contracts\TerminalDriver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Contracts\AgentContract;

/**
 * What the driver of an agent runs in, when that is something a user can open.
 */
enum DriverHost
{
    use ComparesSelf;

    /**
     * The driver of its main agent.
     */
    case MainAgent;

    /**
     * A terminal the user can type in.
     */
    case Terminal;

    /**
     * No window: it runs on the user's machine and is followed in its chat.
     */
    case Headless;

    /**
     * What this agent runs in, or ran in last; none where that says nothing to a user, as in its container.
     *
     * @param  AgentContract  $agent
     * @param  Option<class-string<Driver>>  $lastRunDriver  the driver of its newest run; none before its first
     * @return Option<self>
     */
    public static function of(AgentContract $agent, Option $lastRunDriver = new None()): Option
    {
        $driver = $lastRunDriver->getOrElse($agent->driver);

        return match (true) {
            $agent->isNative => new Some(self::MainAgent),
            is_a($driver, TerminalDriver::class, true) => new Some(self::Terminal),
            is_a($driver, RelayDriver::class, true) => new Some(self::Headless),
            default => new None(),
        };
    }

    /**
     * The words the user sees for it.
     */
    public function label(): string
    {
        return match ($this) {
            self::MainAgent => __('agents.facts.native'),
            self::Terminal => __('agents.facts.terminal'),
            self::Headless => __('agents.facts.headless'),
        };
    }
}
