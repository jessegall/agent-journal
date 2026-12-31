<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use Generator;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Makes each event the live data of a page listens for happen, and compares the data before and after: one that never
 * changes it only has the browser load the same again.
 *
 * @phpstan-require-extends PageTestCase
 */
trait JudgesIdleReloads
{
    use ReadsLiveValues;

    /**
     * The groups that at the place of one record only say it is deleted, after which its page is not read again.
     */
    private const array ONLY_SAYS_GONE = ['AutomationDraftsEvent'];

    /**
     * The page on which what stands around every page is judged.
     */
    private const string FIRST_PAGE = 'accounts';

    /**
     * The groups no event is made of yet, so what listens for them is not judged: a sign-in and an update go on outside the
     * journal.
     */
    private const array NOT_JUDGED = ['AccountLoginEvent', 'UpdateEvent'];

    /**
     * The groups that change a chat only when its agent works at the terminal of its user, and the page they are judged on.
     */
    private const array AT_TERMINAL = ['PresenceEvent'];

    private const string CHAT = 'chats/{inbox}';

    private const string DELETION = 'AgentDeletionEvent';

    /**
     * Deletes the page a book is opened on, so it comes after what is done with that page.
     */
    private const string PAGE_DELETION = 'BookPagesEvent@book_page';

    /**
     * The group that comes first: the other happenings on a machine take away its rights.
     */
    private const string MACHINE_RUN = 'MachineRunEvent';

    /**
     * Each page this test opens, once for each test its events are divided over.
     *
     * @return Generator<string, array{string, int, bool}>
     */
    public static function judgedPages(): Generator
    {
        foreach (self::addresses() as $address => [$opened]) {
            for ($test = 0; $test < (static::partCountOf($address)); $test++) {
                yield $test === 0 ? $address : "{$address}, more ({$test})" => [$opened, $test, false];
            }
        }

        if (static::opens(self::CHAT)) {
            yield self::CHAT.' of an agent at a terminal' => [self::CHAT, 0, true];
        }
    }

    #[DataProvider('judgedPages')]
    public function test_every_event_a_page_listens_for_changes_its_data(string $address, int $test, bool $isAtTerminal): void
    {
        $this->hasLocalAgent = $isAtTerminal;
        $this->hasChatBeside = $address === self::CHAT;

        $this->listenForChanges();

        $this->openJournal($address);

        $recordIds = [];
        $url = $this->addressWith($address, $recordIds);
        // What stands around every page is judged on the first one.
        $page = $this->pageAt($address, $url, $address === self::FIRST_PAGE);

        $listeners = $this->listenersOf($page, $address);
        $here = $this->listenersHere($listeners, $address, $test);
        $idle = $this->idleReloadsOf($page, $address, $recordIds, $here);
        $known = static::knownIdleOf($address);

        $unknown = array_values(array_diff_key($idle, $known));
        $listed = implode('; ', $unknown);

        $this->assertSame(
            [],
            $unknown,
            "Name the events that change it, or say in MakesPageEvents what else makes this one happen: {$listed}",
        );

        // What no page listens for at all is looked for once, in the first test of the page.
        $gone = $test === 0 ? array_diff_key($known, self::keysOf($listeners)) : [];
        $changes = array_diff_key(array_intersect_key($known, self::keysOf($here)), $idle);

        $this->assertSame(
            [],
            array_keys($gone + $changes),
            'Take out of KnownIdleReloads what is read for nothing no more.',
        );
    }

    /**
     * What is read again for an event that never changed it.
     *
     * @param  array<string, mixed>  $page
     * @param  string  $address
     * @param  array<string, string>  $recordIds  the id of each record in the address, by the address up to it
     * @param  array<string, list<string>>  $listeners  the data that listens for each event
     * @return array<string, string> what happened, by the value and the group of events
     */
    private function idleReloadsOf(array $page, string $address, array $recordIds, array $listeners): array
    {
        $idle = [];

        foreach ($listeners as $event => $names) {
            // What shows a time shows another one, also when nothing else of it changed.
            $this->travel(1)->minutes();

            $tried = [];

            $happened = new PageEvent($event, $address, $recordIds);

            foreach ($this->unchangedBy($happened, $page, $names, $tried) as $name) {
                $words = "{$name} is read again for {$event}, and stays the same after: ".implode(', ', $tried);

                $idle["{$name} for {$happened->group()}"] = $words;
            }
        }

        return $idle;
    }

    /**
     * Whether the value of the page at the address is one this test judges.
     */
    private function judgesValue(string $address, string $name): bool
    {
        return true;
    }

    /**
     * The data that listens for each event that is judged on this page. What an address above this one shows too is
     * judged there, and what every page shows on the first page alone.
     *
     * @param  array<string, mixed>  $page
     * @param  string  $address
     * @return array<string, list<string>>
     */
    private function listenersOf(array $page, string $address): array
    {
        $listeners = [];

        foreach ($page['listeners'] as $name => $events) {
            if (self::isJudgedElsewhere($name, $address) || ! $this->judgesValue($address, $name)) {
                continue;
            }

            foreach ($events as $event) {
                $listeners[ltrim($event, '.')][] = $name;
            }
        }

        ksort($listeners);

        // A deleted agent does nothing any more, so what happens when one is deleted comes last.
        uksort($listeners, static fn (string $one, string $other): int => self::rankOf($one) <=> self::rankOf($other));

        return array_filter($listeners, $this->isJudged(...), ARRAY_FILTER_USE_KEY);
    }

    /**
     * Those of the events that fall to this test.
     *
     * @param  array<string, list<string>>  $listeners
     * @param  string  $address
     * @param  int  $test
     * @return array<string, list<string>>
     */
    private function listenersHere(array $listeners, string $address, int $test): array
    {
        $positions = array_flip(array_keys($listeners));
        $tests = $this->hasLocalAgent ? 1 : static::partCountOf($address);

        return array_filter(
            $listeners,
            static fn (string $event): bool => $test === $positions[$event] % $tests,
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * Each value with each group of events it listens for, as the list of idle reloads names them.
     *
     * @param  array<string, list<string>>  $listeners
     * @return array<string, true>
     */
    private static function keysOf(array $listeners): array
    {
        $keys = [];

        foreach ($listeners as $event => $names) {
            $group = explode('@', $event)[0];

            foreach ($names as $name) {
                $keys["{$name} for {$group}"] = true;
            }
        }

        return $keys;
    }

    /**
     * Where the happenings of the event stand among those of the others.
     */
    private static function rankOf(string $event): int
    {
        return match (true) {
            str_starts_with($event, self::MACHINE_RUN) => 0,
            str_starts_with($event, self::DELETION), str_starts_with($event, self::PAGE_DELETION) => 2,
            default => 1,
        };
    }

    /**
     * Whether the event can be made to happen here: a broadcast that brings the data itself has nothing read again.
     */
    private function isJudged(string $event): bool
    {
        $group = explode('@', $event)[0];
        $isAtTerminal = in_array($group, self::AT_TERMINAL, true);
        $saysGone = str_contains($event, '@') && in_array($group, self::ONLY_SAYS_GONE, true);

        return str_ends_with($group, 'Event')
            && ! in_array($group, self::NOT_JUDGED, true)
            && ! $saysGone
            && $isAtTerminal === $this->hasLocalAgent;
    }

    /**
     * Whether another page is the one that is judged for the data.
     */
    private static function isJudgedElsewhere(string $name, string $address): bool
    {
        if (self::isAroundPage($name, $address)) {
            return $address !== self::FIRST_PAGE;
        }

        return self::isShownAbove($name, $address);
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

        if ($tried === []) {
            $this->noteNotHappened($event);

            return [];
        }

        return $names;
    }
}
