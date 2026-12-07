<?php

declare(strict_types=1);

namespace App\Messages;

use App\Actors\ActorReference;
use App\Actors\Enums\ActorAbility;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Messages\Enums\ReaderAction;
use Domain\Profiles\Models\Profile;
use App\Resolvers\Agents\AgentResolver;
use Domain\Profiles\Resolvers\ProfileResolver;
use App\Support\Resolver\Attributes\Resolver;
use PhpOption\Option;

/**
 * What a reader's profile says about the work of a message it read: the explicit choice of the profile revision its
 * session runs, else its role's default. Agents answer by default, as they always did; a user only reads. One request
 * reads each reader's answer once, as a bulk read raises a fact per message.
 */
final class ReaderWorkProfile
{
    /**
     * @var array<string, ReaderAction>
     */
    private array $actions = [];

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private readonly ProfileResolver $profile,

    ) {}

    public function actionFor(ActorReference $reader): ReaderAction
    {
        return $this->actions[$reader->text()] ??= $this->readActionFor($reader);
    }

    private function readActionFor(ActorReference $reader): ReaderAction
    {
        if (! ActorAbility::WorksInSessions->isHeldBy($reader)) {
            return ReaderAction::Observe;
        }

        $agent = AgentResolver::option($reader->id)->resolve();
        $found = $agent->flatMap(self::liveOrLatestSessionOf(...));

        if ($found->isEmpty()) {
            return ReaderAction::Participate;
        }

        $session = $found->get();

        $profile = $this->profile->byKey($session->profile_key)->one()->resolve();

        return $profile->revisions()->atRevision($session->profile_revision)->firstOrFail()->message_work
            ?? ReaderAction::Participate;
    }

    /**
     * @return Option<AgentSession>
     */
    private static function liveOrLatestSessionOf(Agent $agent): Option
    {
        return Option::fromValue($agent->liveSession ?? $agent->latestSession);
    }
}
