<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Middleware;

use Closure;
use Domain\Chat\Support\ChatAccess;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Keeps everything that is done in a chat from a user who may not see it, before anything of the request is read; to
 * that user the chat does not exist.
 */
final readonly class GuardChat
{
    /**
     * What an address that only shows the chat, or changes the tab of the user alone, needs.
     */
    public const string READ = 'read';

    /**
     * What an address that changes the chat for everyone in it needs.
     */
    public const string WRITE = 'write';

    public function __construct(private ChatAccess $access, private InboxesApi $inboxes) {}

    /**
     * Lets the request through for a chat the user may see, and one that changes the chat only for a user who takes part.
     *
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     * @param  string  $need  what the address needs: read, or write for one that changes the chat
     * @return Response
     */
    public function handle(Request $request, Closure $next, string $need = self::READ): Response
    {
        $inboxId = (string) $request->route('inbox');

        if (! $this->access->isOpenTo($this->inboxes->memberActorIds($inboxId))) {
            throw new NotFoundHttpException();
        }

        if ($need === self::WRITE && ! $this->access->mayWrite($inboxId)) {
            throw new AccessDeniedHttpException(__('chat.access.reads_along'));
        }

        return $next($request);
    }
}
