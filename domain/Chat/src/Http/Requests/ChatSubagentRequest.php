<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Chat\Http\Requests\Concerns\ReadsFileEditKeys;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Illuminate\Container\Attributes\Scoped;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A request about a subagent open in the panel beside its chat.
 */
#[Scoped]
final class ChatSubagentRequest extends RecordRequest
{
    use ReadsFileEditKeys;

    /**
     * The selected subagent, shared by the panel's resolvers during this request.
     */
    private AgentContract $subagent;

    /**
     * The subagent the address names; not found when neither the chat nor a subagent of it started
     * it.
     */
    #[Override]
    public function record(): AgentContract
    {
        $subject = InboxSubject::of((string) $this->route('inbox'));
        $filters = AgentFilters::startedUnder($subject)->only([$this->recordId()]);

        return $this->subagent ??= $this->makeApi(AgentsApi::class)->findFirst($filters)
            ->getOrCall(static fn (): never => throw new NotFoundHttpException());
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
