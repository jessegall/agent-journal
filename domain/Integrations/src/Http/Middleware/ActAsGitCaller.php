<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Middleware;

use App\Engine\Options\Some;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Requests\OptionalInput;
use Closure;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Enums\GitService;
use Domain\Integrations\Support\ContainerCallerReader;
use Domain\Integrations\Support\FetchKeyKeeper;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use SensitiveParameter;
use Symfony\Component\HttpFoundation;

/**
 * Lets a request of Git act as the agent whose container it comes from, by the token in its password: that of an open run,
 * or that of the running background process its username names. The journal's own Git acts as an agent with a key that
 * only fetches. Any other request is refused.
 */
final readonly class ActAsGitCaller
{
    public function __construct(
        private CurrentActor $current,
        private ActorResolver $actors,
        private ContainerCallerReader $callers,
        private FetchKeyKeeper $fetchKeys,
    ) {}

    /**
     * Acts as the agent for the request, or sends Git back for its login.
     */
    public function handle(Request $request, Closure $next): HttpFoundation\Response
    {
        $token = (string) $request->getPassword();

        $found = $this->callers->callerWith((string) $request->getUser(), $token)
            ->orElse($this->callerWithFetchKey($request, $token));

        foreach ($found as $caller) {
            $this->current->actAs($this->actors->actorOf($caller->actorId));

            $request->attributes->set(ContainerCaller::class, $caller);

            return $next($request);
        }

        return new Response(
            status: Response::HTTP_UNAUTHORIZED,
            headers: ['WWW-Authenticate' => 'Basic realm="Journal"'],
        );
    }

    /**
     * The agent the key fetches for; none for a request that pushes. Only the list of branches names its
     * service in the query: any other request does what its address says.
     *
     * @param  Request  $request
     * @param  string  $key
     * @return Option<ContainerCaller>
     */
    private function callerWithFetchKey(Request $request, #[SensitiveParameter] string $key): Option
    {
        if ($request->isMethod(Request::METHOD_GET)) {
            $service = OptionalInput::addressStringOf($request, 'service');
        } else {
            $service = Option::fromValue($request->route('operation'));
        }

        if (! $service->isSameAs(new Some(GitService::UploadPack->value))) {
            return new None();
        }

        return $this->fetchKeys->callerWith($key);
    }
}
