<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\MakeMachineKeys;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\StagesData;
use App\Engine\Options\Option;
use App\Engine\Secrets\StagedSeal;
use App\Engine\Secrets\StagedSeals;
use Closure;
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
    public function __construct(
        private MachineKeyMaker $maker,
        private StagedSeals $seals,
    ) {}

    /**
     * The keys made and sealed before the transaction.
     *
     * @param  MakeMachineKeysCommand  $command
     * @return StagedSeal<MadeMachineKeys>
     */
    #[Override]
    public function stagedFor(Command $command): StagedSeal
    {
        return $this->seals->of($this->keysFor(...));
    }

    /**
     * New keys, sealed; none when the journal has its keys.
     *
     * @param  Closure(string, string): string  $seal
     * @return Option<MadeMachineKeys>
     */
    private function keysFor(Closure $seal): Option
    {
        $isMissing = MachineKeys::query()->doesntExist();

        return Option::when($isMissing, fn (): MadeMachineKeys => $this->maker->make($seal));
    }

    /**
     * Keeps the keys once.
     *
     * @param  StagedSeal<MadeMachineKeys>  $seal
     */
    public function handle(StagedSeal $seal): void
    {
        if (MachineKeys::query()->exists()) {
            return;
        }

        foreach ($seal->take() as $made) {
            MachineKeys::create($made);
        }
    }
}
