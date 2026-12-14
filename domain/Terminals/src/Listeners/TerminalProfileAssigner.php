<?php

declare(strict_types=1);

namespace Domain\Terminals\Listeners;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\ProfilesDomain;
use Domain\Terminals\Events\TerminalChatCreated;
use Domain\Terminals\Menus\ProfileMenu;
use PhpOption\Option;

/**
 * Puts the agent of a new terminal chat on the profile chosen on the start screen's profiles tab.
 */
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class TerminalProfileAssigner
{
    public function __construct(private ProfilesApi $profiles) {}

    /**
     * Adds the agent to the chosen profile; a profile that is no longer offered leaves the agent without one.
     */
    public function handle(TerminalChatCreated $event): void
    {
        $chosen = Option::fromArraysValue($event->tabChoices, ProfileMenu::KEY)->flatMap($this->profiles->find(...));

        foreach ($chosen as $profile) {
            $this->profiles->addAgent($profile->id, $event->agentActorId);
        }
    }
}
