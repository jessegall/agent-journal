<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartSwitchReplacement;

use App\Agents\Commands\StartProfileMain\StartProfileMainCommand;
use App\Agents\Drivers\Enums\DriverSwitchStage;
use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\Agent;
use App\Models\Drivers\DriverSwitch;
use App\Sessions\StartReceipt;
use App\Values\ProfileKey;
use Generator;

final readonly class StartSwitchReplacementHandler implements CommandHandler
{
    /**
     * @return Generator<int, StartProfileMainCommand, StartReceipt, void>
     */
    public function handle(StartSwitchReplacementCommand $command): Generator
    {
        $switch = DriverSwitch::findLockedById($command->switchId);

        if ($switch->stage !== DriverSwitchStage::Stopped) {
            return;
        }

        $agent = Agent::query()->findOrFail($switch->agent_id);

        $receipt = yield StartProfileMainCommand::toTarget(
            $switch->request_id,
            $agent->id,
            ProfileKey::from($agent->profile_key),
            $switch->target,
        );

        $switch->beginStarting($receipt->sessionId);
    }
}
