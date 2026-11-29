<?php

declare(strict_types=1);

namespace App\Http\Middleware\Agents;

use App\Accounts\Enums\CommandEntry;
use App\Actors\ActorStore;
use App\Bus\Attributes\Dispatches;
use App\Bus\CommandEntrance;
use App\Bus\Contracts\CommandBus;
use App\Exceptions\HostCredentialRejected;
use App\Hosts\Contracts\LocalProjectHosts;
use App\Hosts\Contracts\SignedHostCalls;
use App\Hosts\Data\FailedHostCallData;
use App\Hosts\Exceptions\ApiSignatureInvalid;
use App\Hosts\Exceptions\HostRoleRefused;
use App\Hosts\RelayHostReader;
use App\Hosts\Values\HostContext;
use App\Models\Projects\Host;
use App\Projects\Commands\RecordHostCallAnswered\RecordHostCallAnsweredCommand;
use App\Projects\Commands\RecordHostCallFailure\RecordHostCallFailureCommand;
use App\Projects\Enums\HostRouteRole;
use App\Support\Command;
use App\Support\ContainerScope;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as IlluminateResponse;
use Spatie\LaravelData\DataCollection;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admits a signed host call from the hosts the route's role names: enrolled hosts, journal.host:relay for a connected
 * folder's own routes, or journal.host:shared for both, where a relay needs a live binding. The host is bound for this
 * request only, and each answered call is kept for its link warning.
 */
#[Dispatches(RecordHostCallFailureCommand::class)]
#[Dispatches(RecordHostCallAnsweredCommand::class)]
final readonly class AuthenticateHost
{
    public const string RELAY_REQUEST = 'journal.relay_request';

    /**
     * The header a host sends the calls that failed on its side in, on its next call the journal answers.
     */
    private const string FAILED_CALLS_HEADER = 'X-Journal-Failed-Calls';

    /**
     * The most failed calls of one report that are kept, as the host keeps no more.
     */
    private const int FAILED_CALL_LIMIT = 20;

    public function __construct(
        private ContainerScope $scope,
        private SignedHostCalls $calls,
        private LocalProjectHosts $localHosts,
        private ActorStore $actors,
        private CommandEntrance $entrance,
        private CommandBus $commands,
        private RelayHostReader $relayReader,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     * @param  string  $role  the hosts the route admits, journal.host:relay or journal.host:shared; none admits
     *                        enrolled hosts
     */
    public function handle(Request $request, Closure $next, string $role = HostRouteRole::Enrolled->value): Response
    {
        $routeRole = HostRouteRole::from($role);

        try {
            $context = $this->servingContext($this->calls->verify($request), $routeRole);
        } catch (HostCredentialRejected|ApiSignatureInvalid $rejection) {
            return new JsonResponse(['message' => $rejection->getMessage()], Response::HTTP_UNAUTHORIZED);
        } catch (HostRoleRefused $refusal) {
            return new JsonResponse(['message' => $refusal->getMessage()], Response::HTTP_FORBIDDEN);
        }

        $response = $this->scope->with(HostContext::class, $context, function () use ($context, $routeRole, $request, $next): Response {
            if ($context->bindingIds !== [] || ! $routeRole->isForEnrolledHosts()) {
                $this->relayReader->assertRequest($request);
                $request->attributes->set(self::RELAY_REQUEST, true);
            }

            $handle = fn (): Response => $next($request);

            return $this->entrance->through(
                CommandEntry::HostControl,
                fn (): Response => $this->actors->actAsSystem('host request', $handle),
            );
        });

        $this->recordCallOutcome($context->hostId, $request, $response);

        return $response;
    }

    /**
     * Keeps a server error the call was answered with, or that it was answered when that ends a failure, carries the
     * host's own report of failed calls, or follows a minute of quiet.
     */
    private function recordCallOutcome(string $hostId, Request $request, Response $response): void
    {
        $route = '/'.$request->path();

        if ($response->getStatusCode() >= Response::HTTP_INTERNAL_SERVER_ERROR) {
            $this->runForHost(
                new RecordHostCallFailureCommand(
                    $hostId,
                    $route,
                    $response->getStatusCode(),
                    $this->reasonOf($response),
                ),
            );

            return;
        }

        $reported = $this->reportedFailures($request);

        $host = Host::query()->findOrFail($hostId);

        if ($host->hasAnswerToRecord($route, $reported, CarbonImmutable::now())) {
            $this->runForHost(new RecordHostCallAnsweredCommand($hostId, $route, $reported));
        }
    }

    /**
     * @param  Command<void>  $command
     */
    private function runForHost(Command $command): void
    {
        $this->entrance->through(
            CommandEntry::HostControl,
            fn () => $this->actors->actAsSystem('host request', fn () => $this->commands->run($command)),
        );
    }

    /**
     * Why the journal failed the call: the exception it answered with, else the status's own name.
     */
    private function reasonOf(Response $response): string
    {
        $exception = $response instanceof IlluminateResponse
            || $response instanceof JsonResponse
            ? $response->exception
            : null;

        $reason = $exception?->getMessage() ?? Response::$statusTexts[$response->getStatusCode()] ?? 'Server error';

        return mb_substr($reason, 0, 300);
    }

    /**
     * The calls the host reports failed on its side, as the host's client sends them, at most its limit of them.
     *
     * @return list<FailedHostCallData>
     */
    private function reportedFailures(Request $request): array
    {
        $header = $request->header(self::FAILED_CALLS_HEADER);

        if (! is_string($header)) {
            return [];
        }

        $calls = FailedHostCallData::collect(
            json_decode($header, true, flags: JSON_THROW_ON_ERROR),
            DataCollection::class,
        );

        return array_values(array_slice($calls->items(), 0, self::FAILED_CALL_LIMIT));
    }

    /**
     * The call as the route admits it: an enrolled host as it is, a relay only where the route admits relays, and on a
     * route both share only as the relay of its live binding.
     *
     * @throws HostRoleRefused
     */
    private function servingContext(HostContext $context, HostRouteRole $role): HostContext
    {
        $host = Host::query()->findOrFail($context->hostId);

        if (! $host->isConnectedFolderRelay()) {
            if ($role->isForEnrolledHosts()) {
                return $context;
            }

            throw HostRoleRefused::forRelayOnly($context->hostId);
        }

        if (! $role->isForRelays()) {
            throw HostRoleRefused::forEnrolledOnly($context->hostId);
        }

        if (! $role->isForEnrolledHosts()) {
            return $context;
        }

        foreach ($this->localHosts->liveBindingOf($context->hostId) as $bindingId) {
            return $context->servingBinding($bindingId);
        }

        throw HostRoleRefused::forNoLiveBinding($context->hostId);
    }
}
