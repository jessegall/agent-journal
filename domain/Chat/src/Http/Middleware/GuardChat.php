<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Middleware;

use Closure;
use Domain\Chat\Support\ChatAccess;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Keeps everything that is done in a chat from a user who may not see it, before anything of the request is read; to
 * that user the chat does not exist.
 */
final readonly class GuardChat
{
    public function __construct(private ChatAccess $access, private InboxesApi $inboxes) {}

    /**
     * Lets the request through for a chat the user may see.
     *
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $inboxId = (string) $request->route('inbox');

        if (! $this->access->isOpenTo($this->inboxes->memberActorIds($inboxId))) {
            throw new NotFoundHttpException();
        }

        return $next($request);
    }
}
