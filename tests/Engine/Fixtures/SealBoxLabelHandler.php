<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\StagesData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Secrets\StagedSeal;
use App\Engine\Secrets\StagedSeals;
use Closure;
use Override;
use RuntimeException;

/**
 * @implements StagesData<SealBoxLabelCommand>
 */
#[Handles(SealBoxLabelCommand::class)]
final readonly class SealBoxLabelHandler extends CommandHandler implements StagesData
{
    public function __construct(private StagedSeals $seals) {}

    /**
     * The key sealed before the transaction.
     *
     * @param  SealBoxLabelCommand  $command
     * @return StagedSeal<string>
     */
    #[Override]
    public function stagedFor(Command $command): StagedSeal
    {
        return $this->seals->of(static fn (Closure $seal): Option => new Some($seal('key', 'box')));
    }

    /**
     * Labels the box, and fails after that when the command asks for it.
     *
     * @param  SealBoxLabelCommand  $command
     * @param  Box  $box
     * @param  StagedSeal<string>  $seal
     * @return Box
     */
    public function handle(SealBoxLabelCommand $command, Box $box, StagedSeal $seal): Box
    {
        $box->updateWith(LabelBoxData::from(['label' => $seal->take()->get()]));

        if ($command->isRefused) {
            throw new RuntimeException('Refused.');
        }

        return $box;
    }
}
