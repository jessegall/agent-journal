<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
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
     * What the driver of this agent runs in; none for one that runs without either, as that says nothing to a user.
     *
     * @param  AgentContract  $agent
     * @return Option<self>
     */
    public static function of(AgentContract $agent): Option
    {
        return match (true) {
            $agent->isNative => new Some(self::MainAgent),
            is_a($agent->driver, TerminalDriver::class, true) => new Some(self::Terminal),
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
        };
    }
}
