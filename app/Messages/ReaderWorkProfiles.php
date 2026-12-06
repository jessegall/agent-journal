<?php

declare(strict_types=1);

namespace App\Messages;

use App\Actors\ActorReference;
use App\Actors\Enums\ActorAbility;
use App\Messages\Enums\ReaderAction;
use App\Profiles\Models\Profile;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Profiles\ProfileResolver;
use App\Resolvers\Profiles\ProfileRevisionResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * What a reader's profile says about the work of a message it read: the explicit choice of the profile revision its
 * session runs, else its role's default. Agents answer by default, as they always did; a user only reads. One request
 * reads each reader's answer once, as a bulk read raises a fact per message.
 */
final class ReaderWorkProfiles
{
    /**
     * @var array<string, ReaderAction>
     */
    private array $actions = [];

    public function __construct(
        #[Resolver]
        private readonly AgentSessionResolver $agentSessionResolver,
        #[Resolver]
        private readonly ProfileResolver $profileResolver,
        #[Resolver]
        private readonly ProfileRevisionResolver $profileRevisionResolver,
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

        $found = $this->agentSessionResolver->liveFor($reader->id)->optional()->resolve();

        if ($found->isEmpty()) {
            $found = $this->agentSessionResolver->latestFor($reader->id)->optional()->resolve();
        }

        if ($found->isEmpty()) {
            return ReaderAction::Participate;
        }

        $session = $found->get();

        $profile = $this->profileResolver->byKey($session->profile_key)->one()->resolve();

        return $this->profileRevisionResolver->numbered($profile, $session->profile_revision)->resolve()->message_work
            ?? ReaderAction::Participate;
    }
}
