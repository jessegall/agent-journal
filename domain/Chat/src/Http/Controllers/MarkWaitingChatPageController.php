<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use Carbon\CarbonImmutable;
use Domain\Chat\Http\Requests\MarkWaitingChatPageRequest;
use Domain\Chat\Support\WaitingChatPages;
use Illuminate\Http\Response;

/**
 * Keeps that a new chat's page shows a command and waits for its chat.
 */
final readonly class MarkWaitingChatPageController
{
    public function __construct(private WaitingChatPages $pages, private CurrentActor $current) {}

    /**
     * Counts the viewer's page as waiting until the command ends.
     */
    public function __invoke(MarkWaitingChatPageRequest $request): Response
    {
        $actorId = $this->current->actor()->actorId();
        $until = $request->commandEnd()->map(CarbonImmutable::parse(...))->getOrElse(WaitingChatPages::latestEnd());

        $this->pages->add($actorId, $request->projectId(), $until);

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
