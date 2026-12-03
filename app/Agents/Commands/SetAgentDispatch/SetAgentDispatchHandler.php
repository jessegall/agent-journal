<?php

declare(strict_types=1);

namespace App\Agents\Commands\SetAgentDispatch;

use App\Access\Exceptions\ActorNotAllowed;
use App\Access\JournalAdmission;
use App\Agents\Exceptions\DispatchSettingRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Profiles\Data\ProfileAuthorization;
use App\Profiles\Data\ProfileKey;
use App\Sessions\Contracts\ProfileRepository;

final readonly class SetAgentDispatchHandler implements CommandHandler
{
    public function __construct(private ProfileRepository $profiles, private JournalAdmission $owners) {}

    /**
     * The owner's setting, weighed against the profile the agent runs on now, or would start on while idle.
     *
     * @throws ActorNotAllowed when anyone but the installation's owner asks
     * @throws DispatchSettingRefused
     */
    public function handle(SetAgentDispatchCommand $command): void
    {
        if (! $this->owners->isOwner($command->dispatchedBy())) {
            throw ActorNotAllowed::asNonOwner();
        }

        $agent = Agent::findLockedForSettings($command->agentId);
        $agent->setDispatch($command->setting, $command->isEnabled, $this->profileOf($agent));
    }

    private function profileOf(Agent $agent): ProfileAuthorization
    {
        $session = AgentSession::findLiveOf($agent->id);

        if ($session === null) {
            $key = ProfileKey::fromString($agent->profile_key);

            return $this->profiles->snapshotFor($key)->authorization;
        }

        $key = ProfileKey::fromString($session->profile_key);

        return $this->profiles->admittedPin($key, $session->profile_revision)->authorization;
    }
}
