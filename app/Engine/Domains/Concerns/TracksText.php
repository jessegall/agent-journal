<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Some;
use Illuminate\Container\Container;

/**
 * Keeps the digest of the text an agent reads of a record, and the actor who wrote it last, in text_digest and
 * text_actor_id. A change of anything else leaves both.
 */
trait TracksText
{
    /**
     * The text an agent reads of the record.
     */
    abstract protected function trackedText(): string;

    /**
     * Writes down the digest of the text and the actor who acts, when the text changed.
     */
    protected function trackText(): void
    {
        $digest = hash('sha256', $this->trackedText());

        $isSame = $this->text_digest === $digest;

        if ($isSame) {
            return;
        }

        $this->text_digest = $digest;

        $actor = Container::getInstance()->make(CurrentActor::class)->actor();

        $this->text_actor_id = new Some($actor->actorId());
    }
}
