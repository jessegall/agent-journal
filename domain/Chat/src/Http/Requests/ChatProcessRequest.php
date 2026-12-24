<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Dto\ProcessObservation;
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
     * The process the address names; not found when no run of the chat holds it.
     */
    #[Override]
    public function record(): ProcessResource
    {
        return $this->observation()->getOrThrow(new NotFoundHttpException())->process;
    }

    /**
     * The process with all it printed, of the chat or of a subagent whose work shows there; none for one of another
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
     * What the run of the process works for, when a user sees that work in this chat.
     *
     * @return Option<string>
     */
    private function shownSubject(): Option
    {
        return $this->makeApi(DriverRunStore::class)->originOfProcess($this->recordId())
            ->filter($this->isShownHere(...))
            ->map(static fn (RunOrigin $run): string => $run->subject);
    }

    /**
     * Whether a user sees the work of the run in this chat.
     */
    private function isShownHere(RunOrigin $run): bool
    {
        return $this->makeApi(UserChats::class)
            ->shownFor($run->actorId, InboxSubject::inboxIdOf($run->subject))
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
