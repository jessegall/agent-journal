<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Dto\ProcessOrigin;
use App\Engine\Shell\Resources\ProcessResource;
use App\Http\Requests\RecordRequest;
use Domain\Core\Agents\Contracts\UserChats;
use Domain\Core\Agents\InboxSubject;
use Illuminate\Container\Attributes\Scoped;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A request about a process open in the panel beside its chat.
 */
#[Scoped]
final class ChatProcessRequest extends RecordRequest
{
    /**
     * The process the address names; not found when the chat does not show it.
     */
    #[Override]
    public function record(): ProcessResource
    {
        return $this->observation()->getOrThrow(new NotFoundHttpException())->process;
    }

    /**
     * The process with all it printed, of the chat or of a child agent whose work shows there; none for one of another
     * chat, or one that is no longer kept.
     *
     * @return Option<ProcessObservation>
     */
    public function observation(): Option
    {
        return once(function (): Option {
            $subject = $this->shownSubject()->getOrElse(InboxSubject::of($this->inboxId()));

            return $this->makeApi(ProcessReader::class)->wholeObservationOf($subject, $this->recordId());
        });
    }

    /**
     * What the process is shown with, when a user sees that in this chat.
     *
     * @return Option<string>
     */
    private function shownSubject(): Option
    {
        return $this->makeApi(ProcessReader::class)->originOf($this->recordId())
            ->filter($this->isShownHere(...))
            ->map(static fn (ProcessOrigin $origin): string => $origin->subject);
    }

    /**
     * Whether a user sees the process in this chat.
     */
    private function isShownHere(ProcessOrigin $origin): bool
    {
        return $this->makeApi(UserChats::class)
            ->shownFor($origin->actorId, InboxSubject::inboxIdOf($origin->subject))
            ->isSameAs(new Some($this->inboxId()));
    }

    /**
     * The id of the chat the process is open beside.
     */
    public function inboxId(): string
    {
        return (string) $this->route('inbox');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function routeParameter(): string
    {
        return self::PANEL_PARAMETER;
    }
}
