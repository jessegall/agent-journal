<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Resources\ProcessResource;
use App\Http\Requests\RecordRequest;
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
     * The process with all it printed; none for one of another chat, or one that is no longer kept.
     *
     * @return Option<ProcessObservation>
     */
    public function observation(): Option
    {
        $subject = InboxSubject::of($this->inboxId());

        return $this->makeApi(ProcessReader::class)->wholeObservationOf($subject, $this->recordId());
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
