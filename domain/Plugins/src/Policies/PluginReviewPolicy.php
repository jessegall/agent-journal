<?php

declare(strict_types=1);

namespace Domain\Plugins\Policies;

use App\Engine\Actors\Attributes\DecidesForUsers;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use Domain\Plugins\Models\PluginReview;
use Domain\Plugins\Support\ResultRecipients;

/**
 * A review is read by who may read its check, written by its own agent alone, and stopped by an owner of the journal or
 * who started it.
 */
#[DecidesForUsers]
final class PluginReviewPolicy
{
    public function __construct(private ResultRecipients $recipients, private JournalOwners $owners) {}

    /**
     * Whether the actor may read the review.
     */
    public function view(Actor $actor, PluginReview $review): bool
    {
        return $this->recipients->mayRead($actor->actorId(), $review->run);
    }

    /**
     * Whether the actor may give its result.
     */
    public function update(Actor $actor, PluginReview $review): bool
    {
        return $review->agent_actor_id === $actor->actorId();
    }

    /**
     * Whether the actor may stop it.
     */
    public function delete(Actor $actor, PluginReview $review): bool
    {
        return $this->owners->includes($actor) || $review->actor_id === $actor->actorId();
    }
}
