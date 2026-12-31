<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Chat\Http\Requests\Concerns\ReadsOpenedKeys;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\WorkProgresses;
use Domain\Core\Agents\Dto\WorkProgress;
use Domain\Core\Agents\InboxSubject;
use Illuminate\Container\Attributes\Scoped;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A request about a child agent open in the panel beside its chat.
 */
#[Scoped]
final class StartedAgentRequest extends RecordRequest
{
    use ReadsOpenedKeys;

    /**
     * The selected child agent, shared by the panel's resolvers during this request.
     */
    private AgentContract $child;

    /**
     * The child agent the address names; not found when neither the chat nor a child agent of it started it.
     */
    #[Override]
    public function record(): AgentContract
    {
        $subject = InboxSubject::of((string) $this->route('inbox'));
        $filters = AgentFilters::startedUnder($subject)->only([$this->recordId()]);

        return $this->child ??= $this->makeApi(AgentsApi::class)->findFirst($filters)
            ->getOrCall(static fn (): never => throw new NotFoundHttpException());
    }

    /**
     * How far the child agent is, worked out once for all that the page reads about it.
     */
    public function progress(): WorkProgress
    {
        return once(function (): WorkProgress {
            $filters = AgentFilters::all()->only($this->record()->id);
            $progresses = $this->container->make(WorkProgresses::class);
            $found = $this->makeApi(AgentsApi::class)->findMany($filters, $progresses);

            return $found->first(default: static fn (): never => throw new NotFoundHttpException());
        });
    }

    /**
     * The key of the tool call whose line the viewer opened.
     */
    public function callKey(): string
    {
        return $this->string('call')->toString();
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
