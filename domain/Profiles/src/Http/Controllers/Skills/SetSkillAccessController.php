<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers\Skills;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\SetProfileSkillAccess\SetProfileSkillAccessCommand;
use Domain\Profiles\Http\Requests\Skills\SetSkillAccessRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Sets what one profile's agents get of a skill, from the skill's page or the profile's, and returns to that page.
 *
 * @deprecated
 */
final readonly class SetSkillAccessController
{
    #[DispatchesCommand(SetProfileSkillAccessCommand::class)]
    public function __invoke(
        string $skill,
        string $profile,
        SetSkillAccessRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $profileKey = StartProfileKey::fromString($profile);
        $commands->run(new SetProfileSkillAccessCommand($profileKey, skill: $skill, access: $request->access()));

        return $responses->back();
    }
}
