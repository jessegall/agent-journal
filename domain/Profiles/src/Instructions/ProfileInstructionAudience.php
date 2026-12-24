<?php

declare(strict_types=1);

namespace Domain\Profiles\Instructions;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\EditorDetailData;
use Domain\Instructions\Contracts\InstructionAudience;
use Domain\Instructions\InstructionsDomain;
use Domain\Profiles\Commands\SwitchProfileInstruction\SwitchProfileInstructionCommand;
use Domain\Profiles\Models\Profile;
use Override;

/**
 * The profiles whose agents get an instruction.
 */
#[RequiresOptionalDomain(InstructionsDomain::class)]
final readonly class ProfileInstructionAudience implements InstructionAudience
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function switchesFor(string $instructionKey): array
    {
        return Profile::query()->offered()->get()
            ->map(self::switchOf(?, $instructionKey))
            ->values()
            ->all();
    }

    /**
     * The switch of one profile, saved at once.
     */
    private static function switchOf(Profile $profile, string $instructionKey): EditorDetailData
    {
        $address = ReaderActionAddress::of(SwitchProfileInstructionCommand::class, $profile->id, [
            'instructionKey' => $instructionKey,
            ...ReaderActionAddress::QUIET,
        ]);

        $isGiven = ! $profile->excludes($instructionKey);

        return EditorDetailData::switch('isGiven', $profile->name, $isGiven)->savedAt($address);
    }
}
