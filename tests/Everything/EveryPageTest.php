<?php

declare(strict_types=1);

namespace Tests\Everything;

use App\Engine\Records\Contracts\RecordTypeRegistry;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Inertia\DeferProp;
use Inertia\OptionalProp;
use Inertia\ResponseFactory;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use Tests\Everything\Calls\CallerReader;
use Tests\Everything\Calls\CallGuard;
use Tests\Everything\Calls\Endpoint;
use Tests\Everything\Calls\EndpointList;
use Tests\Everything\Calls\FaultSummary;
use Tests\Everything\Calls\UncallableRegistry;
use Tests\Everything\Inputs\AddressFiller;
use Tests\Everything\Inputs\RecordFinder;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\PagePropsRecorder;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Opens every address of the journal that only reads, in a journal full of records, with the values a page reads later.
 */
#[WalkerTest]
#[TimeLimit(30, 'it opens a page of a journal full of records, with each value it reads later')]
final class EveryPageTest extends FullDatabaseTestCase
{
    /**
     * The most bytes an answer may hold, which is far more than a screen shows.
     */
    private const int MOST_BYTES = 1_000_000;

    #[DataProviderExternal(EndpointList::class, 'reading')]
    public function test_it_opens_in_a_journal_full_of_records(string $name): void
    {
        $this->withExceptionHandling();

        $endpoint = Endpoint::named($name);
        $faults = $this->faultsOf($endpoint);

        if (UncallableRegistry::includes($name)) {
            $this->assertNotSame([], $faults, 'This can be called: take it out of UncallableRegistry.');

            return;
        }

        FaultSummary::count('page');
        FaultSummary::note($name, $faults);

        $this->assertSame([], $faults);
    }

    /**
     * The five largest values of the page, those in a value of the page by themselves, with their bytes.
     *
     * @param  array<string, mixed>  $values
     */
    private static function largestOf(array $values): string
    {
        $sizes = [];

        foreach ($values as $name => $value) {
            foreach (is_array($value) ? $value : [$value] as $key => $part) {
                $sizes["{$name}.{$key}"] = strlen((string) json_encode($part));
            }
        }

        arsort($sizes);

        $largest = array_slice($sizes, 0, 5);

        return implode(', ', array_map(
            static fn (string $name, int $size): string => "{$name} {$size}",
            array_keys($largest),
            $largest,
        ));
    }

    /**
     * What goes wrong when the address is opened, and when what it reads later is read.
     *
     * @param  Endpoint  $endpoint
     * @return list<string>
     */
    private function faultsOf(Endpoint $endpoint): array
    {
        $guard = new CallGuard($this->app->make('events'));
        $recorder = new PagePropsRecorder();

        $this->app->instance(ResponseFactory::class, $recorder);

        $finder = new RecordFinder(DB::connection(), $this->app->make(RecordTypeRegistry::class), $this->recordIds);
        [$address, $missing] = new AddressFiller($finder)->fill($endpoint->address);

        if ($missing !== []) {
            return ['there is no value for '.implode(', ', $missing)];
        }

        $route = $this->app->make(Router::class)->getRoutes()->match(Request::create($address, $endpoint->method));

        $this->callAs(CallerReader::of($route));

        if (CallerReader::isSigned($route) && ! str_contains($address, 'signature=')) {
            $address = URL::signedRoute($route->getName(), $route->parameters(), absolute: false);
        }

        $response = $guard->during(fn () => $this->get($address));
        $faults = $guard->takeFaults();
        $bytes = strlen((string) $response->baseResponse->getContent());

        if ($response->baseResponse->getStatusCode() >= 400) {
            $words = $response->exception === null ? '' : CallGuard::lineOf($response->exception);

            return $faults !== [] ? $faults : ["answers {$response->baseResponse->getStatusCode()} {$words}"];
        }

        if ($bytes > self::MOST_BYTES) {
            $faults[] = "answers with {$bytes} bytes, most in ".self::largestOf($response->inertiaProps());
        }

        $later = array_keys(array_filter(
            $recorder->types,
            static fn (string $type): bool => in_array($type, [DeferProp::class, OptionalProp::class], true),
        ));

        if ($later === [] || $response->isRedirect()) {
            return $faults;
        }

        $page = $response->viewData('page');
        $page = json_decode((string) json_encode($page), true);

        foreach ($later as $value) {
            $read = $guard->during(fn () => $this->reload($page, $value, $address));

            foreach ($guard->takeFaults() as $fault) {
                $faults[] = $fault;
            }

            if ($read->status() >= 400) {
                $words = $read->exception === null ? '' : CallGuard::lineOf($read->exception);
                $faults[] = "answers {$read->status()} {$words}";
            }
        }

        return array_values(array_unique($faults));
    }
}
