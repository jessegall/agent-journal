<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Middleware;

use Closure;
use Domain\Chat\Policies\ChatPolicy;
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

    /**
     * What an address that renames or deletes the chat, or gives it other settings, needs.
     */
    public const string UPDATE = 'update';

    public function __construct(private ChatPolicy $policy) {}

    /**
     * Lets the request through for a chat the user may see, and one that changes the chat only for a user who takes part.
     *
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     * @param  string  $need  what the address needs: read, write, or update for one only the owner may use
     * @return Response
     */
    public function handle(Request $request, Closure $next, string $need = self::READ): Response
    {
        $inboxId = (string) $request->route('inbox');

        if (! $this->policy->view($inboxId)) {
            throw new NotFoundHttpException();
        }

        if ($need === self::WRITE && ! $this->policy->write($inboxId)) {
            throw new AccessDeniedHttpException(__('chat.access.reads_along'));
        }

        if ($need === self::UPDATE && ! $this->policy->update($inboxId)) {
            throw new AccessDeniedHttpException(__('chat.access.not_owner'));
        }

        return $next($request);
    }
}
