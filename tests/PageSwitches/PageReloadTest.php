<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Engine\Reflection\Reflector;
use App\Http\AppContext\AppContextData;
use App\Http\Live\RecordsChanged;
use Illuminate\Contracts\Events\Dispatcher;
use Inertia\Inertia;
use Inertia\ResponseFactory;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\WalkerTest;
use Tools\PageReloads\ListenerRecorder;

/**
 * Every event the live data of a page listens for changes that data: each one is made to happen in the records of the page, and
 * the data is compared before and after. One that never changes it only has the browser load the same again.
 */
#[WalkerTest]
final class PageReloadTest extends PageTestCase
{
    use MakesPageEvents;
    use MakesPageRecords;

    /**
     * The first part of the addresses that are judged; no other page is yet.
     */
    private const array JUDGED = ['accounts', 'chats', 'documents', 'tasks'];

    /**
     * The groups no event is made of yet, so what listens for them is not judged: a sign-in and an update go on outside the
     * journal.
     */
    private const array NOT_JUDGED = ['AccountLoginEvent', 'UpdateEvent'];

    /**
     * How many tests the events of a page are divided over, for the pages that listen for too many for one.
     */
    private const array TESTS = [
        'accounts' => 6,
        'chats' => 5,
        'chats/new' => 3,
        self::CHAT => 25,
        'chats/{inbox}/documents' => 5,
        'chats/{inbox}/documents/{record}' => 4,
        'chats/{inbox}/memories' => 3,
        'chats/{inbox}/memories/{record}' => 2,
        'chats/{inbox}/notes/{record}' => 4,
        'chats/{inbox}/plans' => 2,
        'chats/{inbox}/plans/{record}' => 4,
        'chats/{inbox}/questions/{record}' => 2,
        'chats/{inbox}/subagents/{record}' => 4,
        'chats/{inbox}/subagents/{record}/chat' => 2,
        'chats/{inbox}/tasks' => 5,
        'chats/{inbox}/tasks/{record}' => 6,
        'chats/{inbox}/terminal' => 3,
        'tasks' => 2,
        'tasks/{task}' => 5,
    ];

    /**
     * The groups that change a chat only when its agent works at the terminal of its user, and the page they are judged on.
     */
    private const array AT_TERMINAL = ['PresenceEvent'];

    private const string CHAT = 'chats/{inbox}';

    private const string DELETION = 'AgentDeletionEvent';

    /**
     * The names of the event groups raised since they were last looked at.
     *
     * @var list<string>
     */
    private array $raisedNames = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function opens(string $address): bool
    {
        return in_array(explode('/', $address)[0], self::JUDGED, true) && ! PluginPageSwitchTest::opens($address);
    }

    /**
     * Each page this test opens, once for each test its events are divided over.
     *
     * @return iterable<string, array{string, int, bool}>
     */
    public static function judgedPages(): iterable
    {
        foreach (self::addresses() as $address => [$opened]) {
            for ($test = 0; $test < (self::TESTS[$address] ?? 1); $test++) {
                yield $test === 0 ? $address : "{$address}, more ({$test})" => [$opened, $test, false];
            }
        }

        yield self::CHAT.' of an agent at a terminal' => [self::CHAT, 0, true];
    }

    #[DataProvider('judgedPages')]
    public function test_every_event_a_page_listens_for_changes_its_data(string $address, int $test, bool $isAtTerminal): void
    {
        $this->hasLocalAgent = $isAtTerminal;
        $this->hasChatBeside = $address === self::CHAT;

        $this->listenForChanges();
        $this->openJournal($address);

        $recordIds = [];
        $page = $this->pageAt($address, $this->addressWith($address, $recordIds));

        $this->assertSame(
            [],
            $this->idleReloadsOf($page, $address, $recordIds, $this->listenersOf($page, $address, $test)),
            'Name the events that change it, or say in MakesPageEvents what else makes this one happen.',
        );
    }

    /**
     * Notes the name of each group of events as it is broadcast to the pages.
     */
    private function listenForChanges(): void
    {
        $this->app->make(Dispatcher::class)->listen(RecordsChanged::class, function (RecordsChanged $change): void {
            $this->raisedNames[] = $change->group;
        });
    }

    /**
     * The page as a browser needs it to read its data again, with the events each names; the data itself is not read yet.
     *
     * @param  string  $address
     * @param  string  $url
     * @return array<string, mixed>
     */
    private function pageAt(string $address, string $url): array
    {
        $shown = [self::pagesByAddress()[$address]];

        // What every page shows is judged on the first one.
        if ($address === self::JUDGED[0]) {
            $shown[] = AppContextData::class;
        }

        $inertia = $this->app->make(ResponseFactory::class);
        $listeners = [];
        $version = '';

        foreach ($shown as $class) {
            $recorder = new ListenerRecorder($class);

            Inertia::swap($recorder);
            $this->reload(['version' => '', 'component' => ''], 'none', $url);

            $listeners = [...$listeners, ...$recorder->events->getOrElse([])];
            $version = $version === '' ? $recorder->getVersion() : $version;
        }

        $this->flushHeaders();
        Inertia::swap($inertia);

        return [
            'component' => $recorder->component->get(),
            'version' => $version,
            'url' => $url,
            'listeners' => $listeners,
        ];
    }

    /**
     * What is read again for an event that never changed it.
     *
     * @param  array<string, mixed>  $page
     * @param  string  $address
     * @param  array<string, string>  $recordIds  the id of each record in the address, by the address up to it
     * @param  array<string, list<string>>  $listeners  the data that listens for each event
     * @return list<string>
     */
    private function idleReloadsOf(array $page, string $address, array $recordIds, array $listeners): array
    {
        $idle = [];

        foreach ($listeners as $event => $names) {
            // What shows a time shows another one, also when nothing else of it changed.
            $this->travel(1)->minutes();

            $tried = [];

            foreach ($this->unchangedBy(new PageEvent($event, $address, $recordIds), $page, $names, $tried) as $name) {
                $idle[] = "{$name} is read again for {$event}, and stays the same after: ".implode(', ', $tried);
            }
        }

        return $idle;
    }

    /**
     * The data that listens for each event of this test. What an address above this one shows too is judged there, and what
     * every page shows on the first page alone.
     *
     * @param  array<string, mixed>  $page
     * @param  string  $address
     * @param  int  $test
     * @return array<string, list<string>>
     */
    private function listenersOf(array $page, string $address, int $test): array
    {
        $listeners = [];

        foreach ($page['listeners'] as $name => $events) {
            if (self::isJudgedElsewhere($name, $address)) {
                continue;
            }

            foreach ($events as $event) {
                $listeners[ltrim($event, '.')][] = $name;
            }
        }

        ksort($listeners);

        // A deleted agent does nothing any more, so what happens when one is deleted comes last.
        uksort($listeners, static fn (string $one, string $other): int => str_starts_with($one, self::DELETION)
            <=> str_starts_with($other, self::DELETION));

        $judged = array_filter($listeners, $this->isJudged(...), ARRAY_FILTER_USE_KEY);
        $positions = array_flip(array_keys($judged));
        $tests = $this->hasLocalAgent ? 1 : self::TESTS[$address] ?? 1;

        return array_filter(
            $judged,
            static fn (string $event): bool => $test === $positions[$event] % $tests,
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * Whether the event can be made to happen here: a broadcast that brings the data itself has nothing read again.
     */
    private function isJudged(string $event): bool
    {
        $group = explode('@', $event)[0];
        $isAtTerminal = in_array($group, self::AT_TERMINAL, true);

        return str_ends_with($group, 'Event')
            && ! in_array($group, self::NOT_JUDGED, true)
            && $isAtTerminal === $this->hasLocalAgent;
    }

    /**
     * Whether another page is the one that is judged for the data.
     */
    private static function isJudgedElsewhere(string $name, string $address): bool
    {
        $pages = self::pagesByAddress();

        if (! Reflector::of($pages[$address])->hasProperty($name)) {
            return $address !== self::JUDGED[0];
        }

        $above = array_filter($pages, static fn (string $other): bool => str_starts_with($address, "{$other}/"), ARRAY_FILTER_USE_KEY);

        return array_any($above, static fn (string $page): bool => Reflector::of($page)->hasProperty($name));
    }

    /**
     * What stayed the same each time the event happened.
     *
     * @param  PageEvent  $event
     * @param  array<string, mixed>  $page
     * @param  list<string>  $names
     * @param  list<string>  $tried  what made the event happen
     * @return list<string>
     */
    private function unchangedBy(PageEvent $event, array $page, array $names, array &$tried): array
    {
        $before = $this->valuesOf($page, $names);

        $this->raisedNames = [];

        foreach ($this->happeningsOf($event) as $happening) {
            $isRaised = in_array($event->name, $this->raisedNames, true);
            $after = $this->valuesOf($page, $names);

            if ($isRaised) {
                $tried[] = $happening;
                $names = array_values(array_filter($names, static fn (string $name): bool => $after[$name] === $before[$name]));
            }

            if ($names === []) {
                return [];
            }

            $before = $after;
            $this->raisedNames = [];
        }

        $this->assertNotSame([], $tried, "Nothing in MakesPageEvents makes {$event->name} happen.");

        return $names;
    }

    /**
     * The data with the names, as a reload of the page gives it, with the events each listens for from then on: a member
     * who comes into a chat brings events of their own.
     *
     * @param  array<string, mixed>  $page
     * @param  list<string>  $names
     * @return array<string, array{mixed, mixed}>
     */
    private function valuesOf(array $page, array $names): array
    {
        $read = $this->reload($page, implode(',', $names), $page['url'])->assertOk()->json();

        return array_map(
            static fn (string $name): array => [$read['props'][$name], $read['liveProps'][$name] ?? []],
            array_combine($names, $names),
        );
    }
}
