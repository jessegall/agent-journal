<?php

declare(strict_types=1);

namespace Tests\PageActions;

use App\Engine\Domains\Contracts\Journal;
use App\Http\Actions\PageCommandAccess;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Chat\Support\DocksTasks;
use Tests\PageSwitches\MakesPageRecords;
use Tests\PageSwitches\PageTestCase;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Presses every action the pages of the journal offer, and proves that its response brings what it changed and not the
 * whole page. With PAGE_ACTIONS_FILE set it also writes there what each action brought, one line of JSON for each.
 */
#[WalkerTest]
#[TimeLimit(120, 'it presses every action a page offers, and opens the page anew after each')]
final class ActionReloadTest extends PageTestCase
{
    use DocksTasks;
    use PressesPageActions;
    use MakesPageRecords;
    use ShipsChangedRecords;

    /**
     * @return array<string, array{string}>
     */
    public static function changedShippedRecords(): array
    {
        return [
            'a skill' => ['skills/{skill}'],
            'a profile' => ['profiles/{profile}'],
            'an instruction' => ['instructions/built-in/{piece}'],
        ];
    }

    #[DataProvider('changedShippedRecords')]
    public function test_an_action_on_a_changed_shipped_record_brings_back_what_it_changes(string $address): void
    {
        $this->openJournal($address);
        $this->withExceptionHandling();
        $this->keepSentValues();

        $shown = $this->changedShippedAt($address);

        $this->openWhole($shown);

        $before = $this->openWhole($shown);

        $this->assertSame([], $this->findingsOfActions($before, $shown, $address, null));
    }

    /**
     * {@inheritDoc}
     */
    protected function unpressed(): array
    {
        return UnpressedActionRegistry::names();
    }

    /**
     * Runs after the pages. With only some of them opened it reads the list alone.
     */
    public function test_every_action_is_pressed_or_left_out_with_a_reason(): void
    {
        $actions = $this->writingNames();

        $this->assertSame([], array_values(array_diff(UnpressedActionRegistry::names(), $actions)), 'These are no actions.');

        if (self::$opened < iterator_count(self::addresses())) {
            return;
        }

        $unknown = array_diff($actions, self::$pressed, UnpressedActionRegistry::names());

        $this->assertSame([], array_values($unknown), 'No page offers these: add them to UnpressedActionRegistry.');
        $this->assertSame([], array_values(array_intersect(UnpressedActionRegistry::names(), self::$pressed)));
    }

    /**
     * The name of every command a page may run and of every other route a browser writes to.
     *
     * @return list<string>
     */
    private function writingNames(): array
    {
        $access = $this->app->make(PageCommandAccess::class);

        $commands = array_filter(
            array_column($this->app->make(Journal::class)->commands()->all(), 'name'),
            $access->isForPages(...),
        );

        $routes = array_filter(
            $this->router()->getRoutes()->getRoutes(),
            static fn (Route $route): bool => ! in_array('GET', $route->methods(), true)
                && $route->getName() !== PressedAction::COMMAND_ROUTE
                && in_array('web', $route->gatherMiddleware(), true),
        );

        $names = [
            ...array_map(class_basename(...), $commands),
            ...array_map(PressedAction::nameOfRoute(...), $routes),
        ];

        return array_values(array_unique($names));
    }

    /**
     * Fills the chat of the page with a docked card and many messages, those straight in the table, as none of what
     * follows a message counts. What an action writes is newer than all of it.
     */
    #[WritesRecords('Sending many messages one by one passes the time limit of a test.')]
    protected function fillChat(string $chatId): void
    {
        $writer = $this->viewer()->actorId();
        $body = str_repeat('Words of a message as long as most are. ', 8);

        $this->dockTask($chatId);

        DB::table('messages')->insert(array_map(static fn (int $number): array => [
            'id' => strtolower((string) Str::ulid()),
            'inbox_id' => $chatId,
            'actor_id' => $writer,
            'number' => 1000 + $number,
            'body' => "{$number} {$body}",
            'created_at' => now(),
            'updated_at' => now(),
        ], range(1, 300)));

        $this->travel(5)->minutes();
    }
}
