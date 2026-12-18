<?php

declare(strict_types=1);

namespace Domain\Terminals\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\ProfilesDomain;
use Domain\Terminals\Menus\ProfileMenu;

/**
 * Adds the agent of a new terminal chat to the profile chosen in the terminal's menu.
 */
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class AddAgentToChosenProfile implements Job
{
    /**
     * @param  string  $agentActorId
     * @param  array<string, string>  $tabChoices  the choices made in the terminal's menus, by menu
     */
    public function __construct(public string $agentActorId, public array $tabChoices) {}

    /**
     * Adds the agent to the chosen profile; a profile that is no longer offered leaves the agent without one.
     */
    public function handle(ProfilesApi $profiles): void
    {
        $chosen = Option::fromArraysValue($this->tabChoices, ProfileMenu::KEY)->flatMap($profiles->find(...));

        foreach ($chosen as $profile) {
            $profiles->addAgent($profile->id, $this->agentActorId);
        }
    }
}
