<?php

declare(strict_types=1);

namespace Tests\Everything\Calls;

use App\Engine\Records\Contracts\RecordTypeRegistry;
use Domain\Terminals\Http\Controllers\ShowClientFilesController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;
use Inertia\DeferProp;
use Inertia\OptionalProp;
use Inertia\ResponseFactory;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use Tests\Everything\Inputs\AddressFiller;
use Tests\Everything\Inputs\RecordFinder;
use Tests\Support\PagePropsRecorder;

/**
 * Opens an address that only reads, with the values its page reads later.
 */
trait OpensEveryPage
{
    /**
     * The most bytes an answer may hold, which is far more than a screen shows.
     */
    private const int MOST_BYTES = 1_000_000;

    #[DataProviderExternal(EndpointList::class, 'reading')]
    public function test_it_opens(string $name): void
    {
        $this->withExceptionHandling();

        $endpoint = Endpoint::named($name);

        if ($name === 'GET terminal/files-program/{system}') {
            $this->sealProgram();
        }

        if ($name === 'GET setup/local') {
            $this->post('/setup/local', ['next' => '/setup/local'])->assertRedirect('/setup/local');
        }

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
     * @return string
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

        $records = new RecordFinder(DB::connection(), $this->app->make(RecordTypeRegistry::class), $this->recordIds);
        [$address, $missing] = new AddressFiller($records)->fill($endpoint->address);

        if ($missing !== []) {
            return ['there is no value for '.implode(', ', $missing)];
        }

        $route = $this->app->make(Router::class)->getRoutes()->match(Request::create($address, $endpoint->method));

        $this->callAs(CallerReader::of($route));

        if ($route->getName() === 'terminals.files_program') {
            $address = URL::temporarySignedRoute($route->getName(), now()->addMinutes(10), $route->parameters(), false);
        } elseif (CallerReader::isSigned($route) && ! str_contains($address, 'signature=')) {
            $address = URL::signedRoute($route->getName(), $route->parameters(), absolute: false);
        }

        $query = $records->notedFor("GET {$endpoint->address}");

        if ($query !== []) {
            $address .= '?'.http_build_query($query);
        }

        [$origin] = $this->requestContext("GET {$endpoint->address}");
        $address = $origin.$address;

        $response = $guard->during(fn () => $this->get($address));
        $faults = $guard->takeFaults();
        $bytes = strlen((string) $response->baseResponse->getContent());

        if ($response->baseResponse->getStatusCode() >= 400) {
            $words = $response->exception === null ? '' : CallGuard::lineOf($response->exception);

            if ($faults !== []) {
                return $faults;
            }

            return ["answers {$response->baseResponse->getStatusCode()} {$words}"];
        }

        if ($bytes > self::bytesAllowedBy($route)) {
            $values = match (true) {
                $response->baseResponse instanceof JsonResponse => (array) $response->baseResponse->getData(true),
                $recorder->types !== [] => $response->inertiaProps(),
                default => [],
            };
            $largest = self::largestOf($values);
            $faults[] = $largest === ''
                ? "answers with {$bytes} bytes"
                : "answers with {$bytes} bytes, most in {$largest}";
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

    /**
     * The terminal download uses the byte budget enforced by its client.
     */
    private static function bytesAllowedBy(Route $route): int
    {
        if ($route->getControllerClass() !== ShowClientFilesController::class) {
            return self::MOST_BYTES;
        }

        $client = File::get(base_path('domain/Terminals/resources/terminal/lib/journal-updates.sh'));
        preg_match('/^UPDATE_BYTES_LIMIT=(\d+)$/m', $client, $limit);

        return (int) $limit[1];
    }
}
