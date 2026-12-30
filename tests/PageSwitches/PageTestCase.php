<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Engine\Options\Option;
use App\Http\Controllers\RenderPageController;
use App\Http\Middleware\ServedRequestRecorder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Override;
use Tests\Support\EngineTestCase;
use Tests\Support\Extensions\WalkedExtension;
use Tests\Support\SwitchesPages;

/**
 * The base of every test that opens the pages of the journal by their routes, each with a record made for its address.
 */
abstract class PageTestCase extends EngineTestCase
{
    use ChecksPageComponents;
    use SwitchesPages;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // A page read is a request logged, which would make the log another one at each visit.
        $this->withoutMiddleware(ServedRequestRecorder::class);

        $this->freezeSecond();

        Storage::fake('uploads');

        // Several walks run beside each other, and an update one of them asks for must not show on the pages of another.
        config(['journal.updates.folder' => sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4))]);

        // What is made here is only shown: no program, container or service is reached.
        Queue::fake();

        Http::preventStrayRequests();
    }

    /**
     * {@inheritDoc}
     *
     * What a visit read stays with that visit, and so does the controller its route made, as between two requests of the
     * server.
     */
    #[Override]
    public function call(
        $method,
        $uri,
        $parameters = [],
        $cookies = [],
        $files = [],
        $server = [],
        $content = null,
    ): TestResponse {
        $this->app->forgetScopedInstances();

        foreach (Option::fromValue($this->app->make(Router::class)->current()) as $previous) {
            $previous->flushController();
        }

        $response = parent::call(
            $method,
            $uri,
            $parameters,
            $cookies,
            $files,
            $server,
            $content,
        );

        $this->assertComponentsExist($response);

        return $response;
    }

    /**
     * The pages this test opens, by address.
     *
     * @return iterable<string, array{string}>
     */
    final public static function addresses(): iterable
    {
        foreach (self::pagesByAddress() as $address => $page) {
            if (static::opens($address)) {
                yield $address => [$address];
            }
        }
    }

    /**
     * Whether this test opens the address. Every address is opened by one of the tests.
     */
    abstract protected static function opens(string $address): bool;

    /**
     * Signs in whoever opens the page, with what the page needs beside the records in its address.
     */
    abstract protected function openJournal(string $address): void;

    /**
     * What the address asks beside the records in it; nothing for most.
     */
    protected static function queryOf(string $address): string
    {
        return '';
    }

    /**
     * Makes a record for the last part of the address, which holds the values of the parts before it.
     *
     * @param  string  $address  up to and with the part, such as documents/{document}
     * @param  array<string, string>  $records  what was made for the parts before it, by their address
     * @return string
     */
    abstract protected function recordAt(string $address, array $records): string;

    /**
     * The address with a record in each of its open parts, made when none was made for that part yet.
     *
     * @param  string  $address
     * @param  array<string, string>  $records
     * @return string
     */
    protected function addressWith(string $address, array &$records): string
    {
        preg_match_all('/\{\w+\}/', $address, $placeholders, PREG_OFFSET_CAPTURE);

        $filled = $address;

        foreach ($placeholders[0] as [$placeholder, $start]) {
            $prefix = substr($address, 0, $start + strlen($placeholder));

            $records[$prefix] ??= $this->recordAt($prefix, $records);

            $filled = str_replace($placeholder, $records[$prefix], $filled);
        }

        return "/{$filled}".static::queryOf($address);
    }

    /**
     * The addresses of the pages that are walked.
     *
     * @return list<string>
     */
    final public static function walkedPages(): array
    {
        return array_keys(self::pagesByAddress());
    }

    /**
     * Every page of the journal by its address, as the routes name them.
     *
     * @return array<string, class-string>
     */
    final protected static function pagesByAddress(): array
    {
        static $pages = [];

        if ($pages !== []) {
            return $pages;
        }

        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';

        WalkedExtension::boot($app);

        $app->make(Kernel::class)->bootstrap();

        // This application only reads the routes; each test starts one of its own with its own handlers.
        restore_error_handler();
        restore_exception_handler();

        foreach ($app->make(Router::class)->getRoutes() as $route) {
            $page = $route->defaults[RenderPageController::PAGE] ?? '';

            if ($page !== '' && WalkedExtension::includes($page)) {
                $pages[$route->uri()] = $page;
            }
        }

        ksort($pages);

        return $pages;
    }
}
