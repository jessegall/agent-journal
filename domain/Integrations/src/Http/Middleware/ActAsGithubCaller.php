<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Middleware;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use Closure;
use Domain\Integrations\Support\ContainerCallerReader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a request of the GitHub command line act as the agent whose container it comes from, by the token it signs in with:
 * the name and the token Git gets there too, with a colon between them. Any other request is refused.
 */
final readonly class ActAsGithubCaller
{
    /**
     * The name under which the request holds who it comes from.
     */
    public const string CALLER = 'github-caller';

    /**
     * The word the command line writes before its token.
     */
    private const string SCHEME = 'token ';

    public function __construct(
        private CurrentActor $current,
        private ActorResolver $actors,
        private ContainerCallerReader $callers,
    ) {}

    /**
     * Acts as the agent for the request, or refuses it in the way the command line prints.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $login = Str::after((string) $request->header('Authorization'), self::SCHEME);

        foreach ($this->callers->callerWith(Str::before($login, ':'), Str::after($login, ':')) as $caller) {
            $this->current->actAs($this->actors->actorOf($caller->actorId));
            $request->attributes->set(self::CALLER, $caller);

            return $next($request);
        }

        return new JsonResponse(['message' => __('integrations.prompts.github_api.unknown_caller')], Response::HTTP_FORBIDDEN);
    }
}
