<?php

declare(strict_types=1);

namespace Tests\Http\Examples;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Reflection\Reflector;
use App\Http\Examples\Attributes\ExampleOf;
use App\Http\Examples\Contracts\PageExample;
use App\Http\Examples\ExampleId;
use App\Http\Menus\RecordMenu;
use App\Http\Middleware\HoldExampleChanges;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\Route;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\ChecksPageExamples;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

/**
 * Every example gives its page all the values the page has, each of its own type, and nothing it offers changes anything.
 */
#[WalkerTest]
final class PageExamplesTest extends EngineTestCase
{
    use ChecksPageExamples;
    use CountsDatabaseQueries;

    /**
     * The tables every request writes, whatever it asks for.
     */
    private const string OWN_WRITES = '/"(sessions|cache|cache_locks|request_log_entries|actor_presences|jobs)"/';

    public function test_every_example_opens_with_the_values_of_its_page_in_their_own_types(): void
    {
        $this->actor();

        foreach ($this->examples() as [$example]) {
            $this->assertExampleFitsItsPage($example);
        }
    }

    public function test_opening_an_example_asks_no_table_its_empty_page_does_not(): void
    {
        $this->actor();

        foreach ($this->examples() as [$example, $page]) {
            $path = Reflector::of($page)->attribute(Route::class)->path;
            $this->get($path);
            $ofPage = $this->tablesAskedBy(fn () => $this->get($path)->assertOk());

            foreach ($this->openingsOf($example) as $opened) {
                $address = $this->addressOf($page, $opened);
                $ofExample = $this->tablesAskedBy(fn () => $this->get($address)->assertOk());

                $this->assertSame([], array_values(array_diff($ofExample, $ofPage)), $address);
            }
        }
    }

    public function test_nothing_an_example_offers_changes_anything(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $addresses = $this->offeredAddresses();
        $writes = [];

        DB::listen(static function ($query) use (&$writes): void {
            if (preg_match('/^\s*(insert|update|delete)/i', $query->sql) === 1
                && preg_match(self::OWN_WRITES, $query->sql) === 0) {
                $writes[] = $query->sql;
            }
        });

        foreach ($addresses as $address) {
            $fromExample = $this->post($address, [], [HoldExampleChanges::HEADER => '1']);

            $this->assertTrue($fromExample->isRedirection(), $address);
            $fromExample->assertSessionHasErrors('form');

            if (str_contains(rawurldecode($address), 'example:')) {
                $this->post($address)->assertSessionHasErrors('form');
            }
        }

        $this->assertNotSame([], $addresses);
        $this->assertSame([], $writes);
    }

    /**
     * Each example with the class of its page.
     *
     * @return list<array{PageExample, class-string<PageObject>}>
     */
    private function examples(): array
    {
        $examples = [];

        foreach ($this->domain(Journal::class)->extensions()->implementing(PageExample::class)->all() as $class) {
            $examples[] = [$class->make(), $class->attribute(ExampleOf::class)->page];
        }

        return $examples;
    }

    /**
     * Every address anything on an example, or in a menu of it, would send a change to.
     *
     * @return list<string>
     */
    private function offeredAddresses(): array
    {
        $sent = [];

        foreach ($this->examples() as [$example, $page]) {
            foreach ($this->openingsOf($example) as $opened) {
                $sent[] = $this->get($this->addressOf($page, $opened))->inertiaProps();
            }

            foreach ($example->openedKeys() as $key) {
                foreach ($example->actionsOf($key) as $actions) {
                    $sent[] = RecordMenu::ofActions(ExampleId::of($key), $actions)->toArray();
                }
            }
        }

        $flat = json_decode(json_encode($sent, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);
        $addresses = [];

        array_walk_recursive($flat, static function (mixed $value) use (&$addresses): void {
            if (is_string($value) && str_starts_with($value, '/actions/')) {
                $addresses[$value] = $value;
            }
        });

        return array_values($addresses);
    }
}
