<?php

declare(strict_types=1);

namespace App\Messages;

use App\Agents\Models\AgentSession;
use App\Messages\Enums\ReaderAction;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Models\Profile;
use App\Profiles\Models\ProfileRevision;
use App\Support\ActorReference;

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

    public function actionFor(ActorReference $reader): ReaderAction
    {
        return $this->actions[$reader->text()] ??= $this->readActionFor($reader);
    }

    private function readActionFor(ActorReference $reader): ReaderAction
    {
        if (! $reader->isAgent()) {
            return ReaderAction::Observe;
        }

        $session = AgentSession::findLiveOf($reader->id) ?? AgentSession::findLatestOf($reader->id);

        if ($session === null) {
            return ReaderAction::Participate;
        }

        $profile = Profile::findByKey(ProfileKey::fromString($session->profile_key));

        return ProfileRevision::findNumbered($profile, $session->profile_revision)->message_work
            ?? ReaderAction::Participate;
    }
}
