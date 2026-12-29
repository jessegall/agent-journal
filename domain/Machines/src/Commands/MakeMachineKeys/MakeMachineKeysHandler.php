<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\MakeMachineKeys;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\StagesData;
use App\Engine\Secrets\StagedSeal;
use Domain\Machines\Dto\MadeMachineKeys;
use Domain\Machines\Models\MachineKeys;
use Domain\Machines\Support\MachineKeyMaker;
use Override;

/**
 * @implements StagesData<MakeMachineKeysCommand>
 */
#[Handles(MakeMachineKeysCommand::class)]
final readonly class MakeMachineKeysHandler extends CommandHandler implements StagesData
{
    public function __construct(private MachineKeyMaker $maker) {}

    /**
     * The keys made and sealed before the transaction.
     *
     * @param  MakeMachineKeysCommand  $command
     * @return StagedSeal<MadeMachineKeys>
     */
    #[Override]
    public function stagedFor(Command $command): StagedSeal
    {
        return $this->maker->staged();
    }

    /**
     * Keeps the keys once.
     *
     * @param  StagedSeal<MadeMachineKeys>  $seal
     */
    public function handle(StagedSeal $seal): void
    {
        MachineKeys::keep($seal);
    }
}
