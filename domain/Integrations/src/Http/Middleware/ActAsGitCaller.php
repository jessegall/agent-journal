<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Middleware;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use Closure;
use Domain\Integrations\Enums\GitService;
use Domain\Integrations\Support\FetchKeyStore;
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
        private DriverRunStore $runs,
        private ShellSegmentReader $segments,
        private FetchKeyStore $fetchKeys,
    ) {}

    /**
     * Acts as the agent for the request, or sends Git back for its login.
     */
    public function handle(Request $request, Closure $next): HttpFoundation\Response
    {
        $token = (string) $request->getPassword();

        $actorId = $this->runs->openRunWithToken($token)
            ->map(static fn (DriverRun $run): string => $run->actor_id)
            ->orElse($this->segments->actorWithProcessToken((string) $request->getUser(), $token))
            ->orElse($this->actorWithFetchKey($request, $token));

        foreach ($actorId as $found) {
            $this->current->actAs($this->actors->actorOf($found));

            return $next($request);
        }

        return new Response(
            status: Response::HTTP_UNAUTHORIZED,
            headers: ['WWW-Authenticate' => 'Basic realm="Journal"'],
        );
    }

    /**
     * The id of the actor the key fetches for; none for a request that pushes. Only the list of branches names its
     * service in the query: any other request does what its address says.
     *
     * @param  Request  $request
     * @param  string  $key
     * @return Option<string>
     */
    private function actorWithFetchKey(Request $request, #[SensitiveParameter] string $key): Option
    {
        if ($request->isMethod(Request::METHOD_GET)) {
            $service = $request->query('service');
        } else {
            $service = $request->route('operation');
        }

        if ($service !== GitService::UploadPack->value) {
            return new None();
        }

        return $this->fetchKeys->actorWith($key);
    }
}
