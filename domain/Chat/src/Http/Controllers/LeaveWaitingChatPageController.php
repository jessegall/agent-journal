<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Chat\Http\Requests\LeaveWaitingChatPageRequest;
use Domain\Chat\Support\WaitingChatPages;
use Illuminate\Http\Response;

/**
 * Stops counting a new chat's page as waiting once it is left.
 */
final readonly class LeaveWaitingChatPageController
{
    public function __construct(private WaitingChatPages $pages, private CurrentActor $current) {}

    /**
     * Forgets the viewer's waiting page.
     */
    public function __invoke(LeaveWaitingChatPageRequest $request): Response
    {
        $this->pages->remove($this->current->actor()->actorId(), $request->projectId());

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
