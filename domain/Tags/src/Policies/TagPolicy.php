<?php

declare(strict_types=1);

namespace Domain\Tags\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Tags\Models\Tag;

/**
 * A tag is for whoever finds a record that has it. One that stands on hidden records alone is nobody else's to change.
 */
final class TagPolicy
{
    /**
     * Whether the actor may open the tag.
     */
    public function view(Actor $actor, Tag $tag): bool
    {
        return Tag::query()->openTo($actor)->whereKey($tag->id)->exists();
    }

    /**
     * Whether the actor may rename the tag or join it with another.
     */
    public function update(Actor $actor, Tag $tag): bool
    {
        return $this->view($actor, $tag);
    }

    /**
     * Whether the actor may delete the tag.
     */
    public function delete(Actor $actor, Tag $tag): bool
    {
        return $this->view($actor, $tag);
    }
}
