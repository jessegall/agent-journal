<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Sessions\Contracts\CurrentSession;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The editor of this request: its actor, and for an agent the session of its signed call; a user has no session.
 *
 * @deprecated
 */
#[Scoped]
final readonly class RequestEditor
{
    public function __construct(private CurrentActor $actors, private CurrentSession $session) {}

    public function editor(): ActorReference
    {
        return $this->actors->actor();
    }

    /**
     * The session of the call when it is bound to a start profile, so it edits only the drafts opened in it; none for a
     * user or an agent that is not.
     *
     * @return Option<string>
     */
    public function profileSessionId(): Option
    {
        if ($this->isOutsideStartedSession()) {
            return None::create();
        }

        return new Some($this->session->sessionId());
    }

    private function isOutsideStartedSession(): bool
    {
        return $this->actors->startProfileAuthority()->isEmpty() || ! $this->session->hasSession();
    }
}
