<?php

declare(strict_types=1);

namespace Tests\Everything\Calls;

use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Support\EndpointRequestReader;
use App\Models\User;
use Closure;
use Domain\Artifacts\Http\Controllers\FollowPlayLinkController;
use Domain\Core\Inboxes\Support\UploadSendLink;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Inertia;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use Tests\Everything\Inputs\AddressFiller;
use Tests\Everything\Inputs\CallInput;
use Tests\Everything\Inputs\RecordFinder;
use Tests\Everything\Inputs\RouteInputs;
use Tests\Everything\Inputs\RuleInputs;
use Tests\Everything\Inputs\RuleValueMaker;

/**
 * Calls an address that changes something with each input the rules of its form give.
 */
trait ChangesEveryAddress
{
    use CallsWithEachInput;

    #[DataProviderExternal(EndpointList::class, 'changing')]
    public function test_it_answers_or_refuses_in_words_with_every_input(string $name): void
    {
        $this->withExceptionHandling();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->prepareWalkedAddress($name);

        $types = $this->app->make(RecordTypeRegistry::class);
        $records = new RecordFinder(DB::connection(), $types, $this->recordIds, 0);
        [, $missing] = new AddressFiller($records)->fill(Endpoint::named($name)->address);

        if ($missing !== []) {
            $this->judgeMissing($name, 'nothing for '.implode(' and ', $missing));

            return;
        }

        $make = fn (RecordFinder $records, array $heard): array => $this->callOf(
            Endpoint::named($name),
            $records,
            $heard,
        );

        $refusal = $name === 'POST artifacts/{artifact}/play/follow' ? self::playRefusal(...) : self::refusalIn(...);

        $this->assertEachRunsOrIsRefused('address', $name, $make, $refusal);
    }

    /**
     * A Play link to an unavailable artifact returns an empty answer in the browser's redirect.
     */
    private static function playRefusal(TestResponse $response): string
    {
        $refusal = self::refusalIn($response);
        $follow = Inertia::getFlashed()[FollowPlayLinkController::ANSWER] ?? [];

        if ($refusal === '' && ($follow['version'] ?? 0) === 0) {
            return 'No playable artifact';
        }

        return $refusal;
    }

    /**
     * The inputs of the endpoint and the call that sends one, at the address with the records of the finder.
     *
     * @param  Endpoint  $endpoint
     * @param  RecordFinder  $finder
     * @param  array<string, mixed>  $heard  the rules by which it refused so far
     * @return array{list<CallInput>, Closure(CallInput): TestResponse}
     */
    private function callOf(Endpoint $endpoint, RecordFinder $finder, array $heard): array
    {
        [$address] = new AddressFiller($finder)->fill($endpoint->address);
        $name = "{$endpoint->method} {$endpoint->address}";
        [$origin, $headers] = $this->requestContext($name);
        $address = $origin.$address;

        $request = Request::create($address, $endpoint->method);
        $route = $this->app->make(Router::class)->getRoutes()->match($request);
        $caller = CallerReader::of($route);
        $user = User::query()->findOrFail($this->viewerId());

        $request->setUserResolver(static fn (): User => $user);

        if ($caller === Caller::Run) {
            $run = DriverRun::query()->issuedToken(self::RUN_TOKEN)->sole();
            $request->attributes->set('driver_run', $run);
        }

        $inputs = new RouteInputs(
            $this->app,
            $this->app->make(EndpointRequestReader::class),
            new RuleInputs(new RuleValueMaker($finder)),
        )->of($route, $request, $heard, $finder->notedFor($name));

        if ($route->getName() === UploadSendLink::ROUTE) {
            $parameters = [...$route->parameters(), 'once' => (string) Str::ulid()];
            $address = URL::temporarySignedRoute(UploadSendLink::ROUTE, now()->addMinutes(10), $parameters, false);
        } elseif (CallerReader::isSigned($route) && ! str_contains($address, 'signature=')) {
            $address = URL::signedRoute($route->getName(), $route->parameters(), absolute: false);
        }

        $call = function (CallInput $input) use ($endpoint, $address, $caller, $user, $headers): TestResponse {
            // A call before this one can have signed the user out.
            $this->actingAs($user);

            $this->callAs($caller);

            $values = self::withFreshFiles($input->values);

            if ($caller !== Caller::User && $caller !== Caller::Visitor && $caller !== Caller::PlayFrame) {
                return $this->json($endpoint->method, $address, $values, $headers);
            }

            $server = $this->transformHeadersToServerVars([
                'Referer' => url('/tasks'),
                'Sec-Fetch-Site' => 'same-origin',
                ...$headers,
            ]);
            $response = $this->call($endpoint->method, $address, $values, server: $server);

            return $this->answerPasswordQuestion($response);
        };

        return [$inputs, $call];
    }

    /**
     * Fails for an address without its records, unless it cannot be called anyway.
     */
    private function judgeMissing(string $name, string $why): void
    {
        $fault = FaultSummary::NEVER_RAN.$why;

        $this->assertTrue(UncallableRegistry::includes($name), FaultSummary::noted($name, $fault));
    }

    /**
     * The actor who calls now.
     */
    private function viewerId(): string
    {
        return $this->recordIds[self::VIEWER];
    }

    /**
     * The values with a new copy of each file, as a call can move or delete the file it gets.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private static function withFreshFiles(array $values): array
    {
        array_walk_recursive($values, static function (mixed &$value): void {
            if ($value instanceof UploadedFile) {
                $value = UploadedFile::fake()->createWithContent($value->getClientOriginalName(), $value->getContent());
            }
        });

        return $values;
    }
}
