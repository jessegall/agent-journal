<?php

declare(strict_types=1);

namespace Tests\Everything;

use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Http\Support\EndpointRequestReader;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use Tests\Everything\Calls\Caller;
use Tests\Everything\Calls\CallerReader;
use Tests\Everything\Calls\CallsWithEachInput;
use Tests\Everything\Calls\Endpoint;
use Tests\Everything\Calls\EndpointList;
use Tests\Everything\Calls\FaultSummary;
use Tests\Everything\Calls\UncallableRegistry;
use Tests\Everything\Inputs\AddressFiller;
use Tests\Everything\Inputs\CallInput;
use Tests\Everything\Inputs\RecordFinder;
use Tests\Everything\Inputs\RouteInputs;
use Tests\Everything\Inputs\RuleInputs;
use Tests\Everything\Inputs\RuleValueMaker;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Calls every address that changes something, with each input the rules of its form give, in a journal full of records.
 */
#[WalkerTest]
#[TimeLimit(60, 'it calls an address with each of its inputs in a journal full of records')]
final class EveryChangeTest extends FullDatabaseTestCase
{
    use CallsWithEachInput;

    #[DataProviderExternal(EndpointList::class, 'changing')]
    public function test_it_answers_or_refuses_in_words_with_every_input(string $name): void
    {
        $this->withExceptionHandling();
        $this->withoutMiddleware(ThrottleRequests::class);

        $types = $this->app->make(RecordTypeRegistry::class);
        $records = new RecordFinder(DB::connection(), $types, $this->recordIds, 0);
        [, $missing] = new AddressFiller($records)->fill(Endpoint::named($name)->address);

        if ($missing !== []) {
            $fault = FaultSummary::NEVER_RAN.'nothing for '.implode(' and ', $missing);

            $this->assertTrue(UncallableRegistry::includes($name), FaultSummary::noted($name, $fault));

            return;
        }

        $make = fn (RecordFinder $records, array $heard): array => $this->callOf(
            Endpoint::named($name),
            $records,
            $heard,
        );

        $this->assertEachRunsOrIsRefused('address', $name, $make, self::refusalIn(...));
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

        $request = Request::create($address, $endpoint->method);
        $route = $this->app->make(Router::class)->getRoutes()->match($request);
        $caller = CallerReader::of($route);
        $user = User::query()->findOrFail($this->recordIds[self::VIEWER]);

        $request->setUserResolver(static fn (): User => $user);

        $inputs = new RouteInputs(
            $this->app,
            $this->app->make(EndpointRequestReader::class),
            new RuleInputs(new RuleValueMaker($finder)),
        )->of($route, $request, $heard, $finder->notedFor("{$endpoint->method} {$endpoint->address}"));

        if (CallerReader::isSigned($route) && ! str_contains($address, 'signature=')) {
            $address = URL::signedRoute($route->getName(), $route->parameters(), absolute: false);
        }

        $call = function (CallInput $input) use ($endpoint, $address, $caller, $user): TestResponse {
            // A call before this one can have signed the user out.
            $this->actingAs($user);
            $this->callAs($caller);

            if ($caller !== Caller::User && $caller !== Caller::Visitor) {
                return $this->json($endpoint->method, $address, self::withFreshFiles($input->values));
            }

            return $this->call(
                $endpoint->method,
                $address,
                self::withFreshFiles($input->values),
                [],
                [],
                ['HTTP_REFERER' => url('/tasks'), 'HTTP_SEC_FETCH_SITE' => 'same-origin'],
            );
        };

        return [$inputs, $call];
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
