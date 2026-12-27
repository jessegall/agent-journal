<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Engine\Reflection\Reflector;
use App\Http\Controllers\RenderPageController;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Inertia\AlwaysProp;
use Inertia\ResponseFactory;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PagePropsRecorder;

/**
 * Opens every page from others and proves that what the browser then shows is the same as the page opened whole. The
 * pages come from the routes, so a new page is tested by itself; only a new sort of record in an address needs a maker.
 */
abstract class PageSwitchTestCase extends PageTestCase
{
    use FindsWideReads;

    /**
     * From how many pages one test opens another; a page of a chat takes the longest to open.
     */
    private const int PAGES_AT_A_TIME = 2;

    private PagePropsRecorder $pageProps;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->pageProps = new PagePropsRecorder();

        $this->app->instance(ResponseFactory::class, $this->pageProps);
    }

    /**
     * Each page this test opens with the pages it is opened from, a few at a time, so no test opens many pages.
     *
     * @return iterable<string, array{string, list<string>}>
     */
    final public static function switches(): iterable
    {
        foreach (self::addresses() as $address => [$opened]) {
            $beside = self::pagesNear($opened);

            // A page with none beside it is still opened whole.
            $groups = $beside === [] ? [[]] : array_chunk($beside, self::PAGES_AT_A_TIME);

            foreach ($groups as $number => $near) {
                yield $number === 0 ? $address : "{$address}, more ({$number})" => [$opened, $near];
            }
        }
    }

    /**
     * @param  string  $address
     * @param  list<string>  $near
     */
    #[DataProvider('switches')]
    public function test_a_page_opened_from_a_page_beside_it_is_the_page_opened_whole(string $address, array $near): void
    {
        $this->openJournal($address);

        $records = [];
        $destination = $this->addressWith($address, $records);
        $shown = [];

        foreach ($near as $from) {
            $shown[] = $this->addressWith($from, $records);
        }

        $this->assertSameFromEach($shown, $destination);
    }

    #[DataProvider('addresses')]
    public function test_a_reload_reads_only_the_props_it_names(string $address): void
    {
        $this->openJournal($address);

        $records = [];
        $destination = $this->addressWith($address, $records);
        $queries = [];
        $recordQueries = [];
        $isWatching = true;

        DB::listen(static function (QueryExecuted $query) use (&$queries, &$recordQueries, &$isWatching): void {
            if (! $isWatching) {
                return;
            }

            $calls = array_filter(
                debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS),
                static fn (array $call): bool => isset($call['class']),
            );

            if (self::isRunByPage($calls)) {
                $queries[] = $query->toRawSql();
            }

            foreach (array_filter($calls, self::isOfRecordRequest(...)) as $call) {
                $recordQueries[] = "{$call['class']}::{$call['function']} {$query->toRawSql()}";

                break;
            }
        });

        $page = $this->openWhole($destination);
        $types = $this->pageProps->types;
        $always = array_keys($types, AlwaysProp::class, true);

        $this->assertSame(array_unique($recordQueries), $recordQueries, 'A page asks for the record of its address once.');

        $queries = [];

        $this->reload($page, 'no-such-prop', $page['url'])->assertOk();

        $this->assertSame([], array_diff($this->pageProps->read, $always), 'A reload that names nothing reads nothing.');
        $this->assertSame([], $queries, 'A page asks the database for nothing outside its closures.');

        // Finding who sent a query takes longer than the query, and from here on nothing looks at them.
        $isWatching = false;

        foreach (array_keys($types) as $name) {
            $this->reload($page, $name, $page['url'])->assertOk();

            $this->assertSame([], array_diff($this->pageProps->read, [$name, ...$always]), "A reload of {$name} alone.");
        }
    }

    #[DataProvider('addresses')]
    public function test_a_page_of_one_record_hears_only_of_that_record(string $address): void
    {
        $this->openJournal($address);

        $recordIds = [];
        $page = $this->openWhole($this->addressWith($address, $recordIds));

        $this->assertSame(
            [],
            $this->wideReadsOf($page, $recordIds),
            'Let the resolver say its place() (PlacedResolver), or read the data with DataResolver::liveReadInRecord.',
        );
    }

    /**
     * Whether the page can be open while the tested one is opened; two steps of a setup may need another state each.
     */
    protected function canBeShown(string $address): bool
    {
        return true;
    }

    /**
     * Asserts that the page is the same opened from each of the others as opened whole. Every record stands before the first
     * page is read and the clock stands still, so a difference comes from the way the page was opened.
     *
     * @param  list<string>  $shown
     * @param  string  $destination
     */
    protected function assertSameFromEach(array $shown, string $destination): void
    {
        $this->freezeTime();

        $this->openWhole($destination);
        $whole = $this->openWhole($destination);

        $this->assertSame([], $this->pageProps->readyMade);

        foreach (array_filter($shown, $this->canBeShown(...)) as $from) {
            $this->assertSameFrom($this->openWhole($from), $whole, $destination);
        }
    }

    /**
     * Whether the page itself asks: not what is around every page, nor the request that checks whether the viewer may open
     * the address.
     *
     * @param  array<int, array{class: class-string, function: string}>  $calls
     * @return bool
     */
    private static function isRunByPage(array $calls): bool
    {
        $isChecked = in_array('validateResolved', array_column($calls, 'function'), true);

        return ! $isChecked && in_array(RenderPageController::class, array_column($calls, 'class'), true);
    }

    /**
     * Whether the call is one of the request that looks up the record of the address.
     *
     * @param  array{class: class-string, function: string}  $call
     * @return bool
     */
    private static function isOfRecordRequest(array $call): bool
    {
        return Reflector::of($call['class'])->is(FormRequest::class);
    }

    /**
     * One other page for every class the page shares with others, the nearest first: a page beside it, one of the same
     * list, one of any kind.
     *
     * @param  string  $address
     * @return list<string>
     */
    private static function pagesNear(string $address): array
    {
        $pages = array_filter(self::pagesByAddress(), static::opens(...), ARRAY_FILTER_USE_KEY);
        $near = [];

        foreach (class_parents($pages[$address]) as $shared) {
            $sharing = array_filter($pages, static fn (string $page): bool => Reflector::of($page)->isSubclassOf($shared));
            $left = array_diff(array_keys($sharing), [$address, ...$near]);

            $near = [...$near, ...array_slice(array_values($left), 0, 1)];
        }

        return $near;
    }
}
