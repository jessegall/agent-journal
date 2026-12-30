<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Engine\Reflection\Reflector;
use App\Http\Screens\CardObject;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PageSwitches\Values\ValueChange;
use Tests\PageSwitches\Values\ValueParts;
use Tests\Support\Attributes\WalkerTest;
use UnhandledMatchError;

/**
 * Every live value of a page is one value: what stands in it changes at the same moments. One whose parts change at
 * different moments has the browser load all of them for each, so it should be several values at the root of the page.
 *
 * A list is good as it is when the browser gets of it what changed: each item that did, whole, and of the others just the
 * digest LeaveOutShownItems sends in their place. An item with over a thousand bytes that stayed the same is too big.
 */
#[WalkerTest]
final class PageValuePartsTest extends PageTestCase
{
    use MakesPageEvents;
    use MakesPageRecords;
    use ReadsLiveValues;

    /**
     * The most bytes that may come along with a change of something else. A value of its own costs about as much.
     */
    private const int MOST_UNCHANGED_BYTES = 200;

    /**
     * How many tests the events of a page are divided over.
     */
    private const int MOST_TESTS = 4;

    /**
     * The same, for the pages that listen for too many events for that.
     */
    private const array TESTS = [
        'chats/{inbox}' => 40,
        'chats/{inbox}/plans/{record}' => 8,
        'chats/{inbox}/tasks/{record}' => 8,
        'images/{image}' => 8,
        'plans/{plan}' => 8,
        'projects/{project}' => 8,
        'scripts/{script}/chat/{inbox}' => 8,
        'tasks/{task}' => 8,
    ];

    /**
     * The parts found in each value, by the page and the name of the value.
     *
     * @var array<string, ValueParts>
     */
    private static array $values = [];

    /**
     * The addresses opened so far.
     *
     * @var array<string, true>
     */
    private static array $opened = [];

    /**
     * The groups of events nothing here makes happen, by the page that listens for them.
     *
     * @var array<string, list<string>>
     */
    private static array $unmade = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function opens(string $address): bool
    {
        return ! PluginPageSwitchTest::opens($address)
            && ! SetupPageSwitchTest::opens($address)
            && ! SignInPageSwitchTest::opens($address)
            && ! FirstAccountPageSwitchTest::opens($address)
            && ! IntegrationPageSwitchTest::opens($address);
    }

    /**
     * Each page, once for each test its events are divided over.
     *
     * @return iterable<string, array{string, int}>
     */
    public static function dividedPages(): iterable
    {
        foreach (self::addresses() as $address => [$opened]) {
            for ($test = 0; $test < (self::TESTS[$address] ?? self::MOST_TESTS); $test++) {
                yield "{$address} ({$test})" => [$opened, $test];
            }
        }
    }

    #[DataProvider('dividedPages')]
    public function test_the_parts_of_a_value_change_together(string $address, int $test): void
    {
        $this->listenForChanges();
        $this->openJournal($address);

        $recordIds = [];
        $url = $this->addressWith($address, $recordIds);
        $class = self::pagesByAddress()[$address];
        $page = $this->withCards($this->pageAt($address, $url, $address === 'accounts'), $class);
        $seen = [];

        foreach ($this->eventsOf($page, $address, $test) as $event => $names) {
            $this->travel(1)->minutes();

            $changesByName = $this->changesBy(new PageEvent($event, $address, $recordIds), $page, $names);

            foreach ($changesByName as $name => $changes) {
                $owner = self::ownerOf($class, $name);

                foreach ($changes as $happening => $change) {
                    self::$values[$owner] ??= new ValueParts();
                    self::$values[$owner]->add($happening, $change);
                    $seen[$owner] = $name;
                }
            }
        }

        self::$opened[$address] = true;

        $this->compareWithOtherRecord($page, $address, $url, $seen);
        $this->addToAssertionCount(1);
    }

    /**
     * Runs after the pages, and judges what they showed. With only some of them opened, a value that is known is left
     * alone.
     */
    public function test_no_value_is_several_values_in_one(): void
    {
        $several = array_filter(
            self::$values,
            static fn (ValueParts $parts): bool => $parts->isSeveral(self::MOST_UNCHANGED_BYTES),
        );

        $known = array_flip($this->knownValues());
        $new = array_diff_key($several, $known);

        if ($new !== []) {
            $describe = static fn (ValueParts $parts, string $name): string => $parts->describe(
                $name,
                self::MOST_UNCHANGED_BYTES,
            );

            uasort($new, static fn (ValueParts $one, ValueParts $other): int => $other->mostUnchangedBytes()
                <=> $one->mostUnchangedBytes());

            $this->fail(implode("\n\n", [
                'Give each part that changes by itself a value of its own at the root of the page.',
                ...array_map($describe, $new, array_keys($new)),
            ]));
        }

        if ($this->areAllPagesOpened()) {
            $settled = array_keys(array_diff_key($known, $several));

            $this->assertSame([], $settled, 'Take what is one value now off the list.');
        }
    }

    /**
     * The values known to be several in one, each with the reason why it stays one behind its name. The list only gets
     * shorter.
     *
     * @return list<string>
     */
    private function knownValues(): array
    {
        $lines = file(__DIR__.'/Values/several-in-one.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];

        return array_map(static fn (string $line): string => Str::before($line, ': '), $lines);
    }

    /**
     * Whether every page was opened in this run.
     */
    private function areAllPagesOpened(): bool
    {
        return count(self::$opened) === iterator_count(self::addresses());
    }

    /**
     * The page with the values of its floating cards, which it reads only once a card opens.
     *
     * @param  array<string, mixed>  $page
     * @param  class-string  $class
     * @return array<string, mixed>
     */
    private function withCards(array $page, string $class): array
    {
        if (! Reflector::of($class)->hasProperty(CardObject::CONTENTS)) {
            return $page;
        }

        $read = $this->reload($page, CardObject::CONTENTS, $page['url'])->assertOk()->json();
        $ofCards = static fn (string $name): bool => str_starts_with($name, CardObject::CONTENTS.'.');
        $eventsOf = static fn (array $value): array => array_merge(...array_column($value['listeners'], 'events'));
        $listeners = array_map($eventsOf, array_filter($read['liveProps'] ?? [], $ofCards, ARRAY_FILTER_USE_KEY));

        return [...$page, 'listeners' => [...$page['listeners'], ...$listeners]];
    }

    /**
     * The value with the class that gives it, so what many pages share is judged as one.
     */
    private static function ownerOf(string $page, string $name): string
    {
        $owner = Reflector::of($page);
        $prop = Str::before($name, '.');

        if (! $owner->hasProperty($prop)) {
            return "AppContextData.{$name}";
        }

        $parents = $owner->parent()->filter(static fn (Reflector $parent): bool => $parent->hasProperty($prop));

        foreach ($parents as $parent) {
            return self::ownerOf($parent->name(), $name);
        }

        foreach ($owner->allTraits() as $trait) {
            if ($trait->hasProperty($prop)) {
                return "{$trait->shortName()}.{$name}";
            }
        }

        return "{$owner->shortName()}.{$name}";
    }

    /**
     * Notes which parts of the values are the same on the page of another record: those are texts and names of the
     * page, and no data of the record.
     *
     * @param  array<string, mixed>  $page
     * @param  string  $address
     * @param  string  $url
     * @param  array<string, string>  $seen  the name of each value, by its owner
     */
    private function compareWithOtherRecord(array $page, string $address, string $url, array $seen): void
    {
        if ($seen === [] || ! str_contains($address, '{')) {
            return;
        }

        $names = array_values($seen);
        $here = $this->valuesOf($page, $names);
        $others = [];
        $there = $this->valuesOf([...$page, 'url' => $this->addressWith($address, $others)], $names);

        foreach ($seen as $owner => $name) {
            self::$values[$owner]->compareWithOther(ValueChange::between($here[$name][0], $there[$name][0]));
        }
    }

    /**
     * The values that listen for each event of this test. What a page above this one shows too is judged there.
     *
     * @param  array<string, mixed>  $page
     * @param  string  $address
     * @param  int  $test
     * @return array<string, list<string>>
     */
    private function eventsOf(array $page, string $address, int $test): array
    {
        $listeners = [];

        foreach ($page['listeners'] as $name => $events) {
            if (! self::isAroundPage($name, $address) && self::isShownAbove($name, $address)) {
                continue;
            }

            foreach ($events as $event) {
                $listeners[ltrim($event, '.')][] = $name;
            }
        }

        // A broadcast that brings the value itself has nothing read again.
        $listeners = array_filter(
            $listeners,
            static fn (string $event): bool => ctype_upper($event[0]),
            ARRAY_FILTER_USE_KEY,
        );

        ksort($listeners);

        $positions = array_flip(array_keys($listeners));
        $tests = self::TESTS[$address] ?? self::MOST_TESTS;

        return array_filter(
            $listeners,
            static fn (string $event): bool => $test === $positions[$event] % $tests,
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * What each happening of the event changed in the values that listen for it. One that brings only its changes by
     * itself, behind the place the page is at, has nothing to split.
     *
     * @param  PageEvent  $event
     * @param  array<string, mixed>  $page
     * @param  list<string>  $names
     * @return array<string, array<string, ValueChange>>
     */
    private function changesBy(PageEvent $event, array $page, array $names): array
    {
        $changes = [];
        $before = $this->valuesOf($page, $names);

        try {
            foreach ($this->happeningsOf($event) as $happening) {
                $after = $this->valuesOf($page, $names);

                foreach ($names as $name) {
                    if (is_array($after[$name][0]) && array_key_exists('changeCursor', $after[$name][0])) {
                        continue;
                    }

                    $changes[$name][$happening] = ValueChange::between($before[$name][0], $after[$name][0]);
                }

                $before = $after;
            }
        } catch (UnhandledMatchError) {
            self::$unmade[$page['component']][] = $event->group();
        }

        return $changes;
    }
}
