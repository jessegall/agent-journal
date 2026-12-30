<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Engine\Reflection\Reflector;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PageSwitches\Values\ValueChange;

/**
 * Makes every filter, search and pager visit of the lists on the pages of a test, as the browser makes it, with the
 * values its component names, and refuses a value that comes back with much that no visit ever changes.
 */
trait VisitsLists
{
    /**
     * The most bytes that may come back without any visit ever changing them.
     */
    private const int MOST_UNCHANGED_BYTES = 200;

    /**
     * Words no record holds, so a search leaves a list empty.
     */
    private const string NOTHING_FOUND = 'zzz-nothing-holds-these-words';

    /**
     * The values a component reads for a filter or a search of the values it shows the filters in; the rest read the
     * value the filters stand in.
     */
    private const array READ_BY_FILTERS = ['filters' => ['results', 'filters']];

    /**
     * How many tests the visits of a page are divided over, so none of them makes them all.
     */
    private const int TESTS = 6;

    /**
     * The parts that changed and the bytes of those that did not, by value and part.
     *
     * @var array<string, array{changed: array<string, true>, unchanged: array<string, int>}>
     */
    private static array $values = [];

    /**
     * The addresses opened so far.
     *
     * @var array<string, true>
     */
    private static array $opened = [];

    /**
     * Each page, once for each test its visits are divided over.
     *
     * @return iterable<string, array{string, int}>
     */
    public static function dividedPages(): iterable
    {
        foreach (self::addresses() as $address => [$opened]) {
            for ($test = 0; $test < self::TESTS; $test++) {
                yield "{$address} ({$test})" => [$opened, $test];
            }
        }
    }

    #[DataProvider('dividedPages')]
    public function test_a_visit_to_narrow_or_page_a_list_brings_what_it_changes(string $address, int $test): void
    {
        $this->openJournal($address);

        $this->makeListedRecords($address);

        $records = [];
        $url = $this->addressWith($address, $records);
        $page = $this->openWhole($url);
        $class = self::pagesByAddress()[$address];

        $ofThisTest = static fn (int $place): bool => $place % self::TESTS === $test;

        foreach (array_filter($this->visitsOf($page), $ofThisTest, ARRAY_FILTER_USE_KEY) as [$href, $names]) {
            $before = array_intersect_key($page['props'], array_flip($names));
            $after = $this->valuesAt($page, $names, $href);

            foreach ($after as $name => $value) {
                $this->keepChange(self::ownerOf($class, $name), ValueChange::between($before[$name] ?? null, $value));
            }
        }

        self::$opened[$address] = true;

        $this->addToAssertionCount(1);
    }

    /**
     * Runs after the pages, and judges what their visits brought.
     */
    public function test_no_value_comes_back_as_it_was(): void
    {
        $findings = array_filter(
            array_map(self::unchangedBytesOf(...), self::$values),
            static fn (int $bytes): bool => $bytes > self::MOST_UNCHANGED_BYTES,
        );

        arsort($findings);

        $this->assertSame([], $findings, 'Bring only what the visit changes, in bytes that came back as they were.');
    }

    /**
     * Makes a record for each list, by the page of one record below it, so that narrowing it changes what it shows.
     */
    private function makeListedRecords(string $address): void
    {
        foreach (array_keys(self::pagesByAddress()) as $other) {
            if (str_starts_with($other, "{$address}/{") && substr_count($other, '/') === substr_count($address, '/') + 1) {
                $records = [];

                $this->addressWith($other, $records);
            }
        }
    }

    /**
     * Each visit the lists of the page offer: the address, and the values its component reads.
     *
     * @param  array<string, mixed>  $page
     * @return list<array{string, list<string>}>
     */
    private function visitsOf(array $page): array
    {
        $visits = [];
        $path = (string) parse_url($page['url'], PHP_URL_PATH);

        foreach ($page['props'] as $name => $value) {
            foreach (self::filtersIn($value) as $filters) {
                $names = self::READ_BY_FILTERS[$name] ?? [$name];

                foreach (self::narrowingHrefs($filters) as $href) {
                    $visits[] = [self::resolved($href, $path), $names];
                }
            }

            foreach (self::pagersIn($value) as $pager) {
                $visits[] = [self::resolved('?page=2', $path), [$name]];
            }
        }

        return $visits;
    }

    /**
     * Where each filter that is off leads, and the address of a search that finds nothing.
     *
     * @param  array<string, mixed>  $filters
     * @return list<string>
     */
    private static function narrowingHrefs(array $filters): array
    {
        $choices = [
            ...$filters['choices'],
            ...array_merge(...array_column($filters['groups'] ?? [], 'choices')),
            ...($filters['owners']['choices'] ?? []),
        ];

        $hrefs = array_column(array_filter($choices, static fn (array $choice): bool => ! $choice['isCurrent']), 'href');
        $search = $filters['search'] ?? null;

        if ($search !== null) {
            $separator = str_contains($search['href'], '?') ? '&' : '?';

            $hrefs[] = "{$search['href']}{$separator}{$search['parameter']}=".self::NOTHING_FOUND;
        }

        return array_values(array_unique($hrefs));
    }

    /**
     * The filters that stand anywhere in the value.
     *
     * @param  mixed  $value
     * @return list<array<string, mixed>>
     */
    private static function filtersIn(mixed $value): array
    {
        return self::foundIn($value, static fn (array $found): bool => isset($found['choices'], $found['clearHref']));
    }

    /**
     * The pagers that stand anywhere in the value.
     *
     * @param  mixed  $value
     * @return list<array<string, mixed>>
     */
    private static function pagersIn(mixed $value): array
    {
        return self::foundIn($value, static fn (array $found): bool => array_key_exists('next_page_url', $found));
    }

    /**
     * The objects anywhere in the value that answer the question.
     *
     * @param  mixed  $value
     * @param  callable(array<array-key, mixed>): bool  $is
     * @return list<array<array-key, mixed>>
     */
    private static function foundIn(mixed $value, callable $is): array
    {
        if (! is_array($value)) {
            return [];
        }

        if ($is($value)) {
            return [$value];
        }

        return array_merge([], ...array_values(array_map(
            static fn (mixed $part): array => self::foundIn($part, $is),
            $value,
        )));
    }

    /**
     * The address a link of the list leads to; one of a query alone stays on the page.
     */
    private static function resolved(string $href, string $path): string
    {
        if (str_starts_with($href, '?')) {
            return "{$path}{$href}";
        }

        return $href;
    }

    /**
     * The values the address gives the page for a reload of the names.
     *
     * @param  array<string, mixed>  $page
     * @param  list<string>  $names
     * @param  string  $address
     * @return array<string, mixed>
     */
    private function valuesAt(array $page, array $names, string $address): array
    {
        $props = $this->reload($page, implode(',', $names), $address)->assertOk()->json('props');

        return array_intersect_key($props, array_flip($names));
    }

    /**
     * Keeps what the visit changed in the value, and the most bytes each part took without changing.
     */
    private function keepChange(string $value, ValueChange $change): void
    {
        self::$values[$value] ??= [
            'changed' => [],
            'unchanged' => [],
        ];

        self::$values[$value]['changed'] += array_fill_keys(array_keys($change->changed), true);

        foreach ($change->unchanged as $part => $bytes) {
            $kept = self::$values[$value]['unchanged'][$part] ?? 0;

            self::$values[$value]['unchanged'][$part] = max($kept, $bytes);
        }
    }

    /**
     * The bytes of the parts of a value that no visit ever changed.
     *
     * @param  array{changed: array<string, true>, unchanged: array<string, int>}  $value
     * @return int
     */
    private static function unchangedBytesOf(array $value): int
    {
        return array_sum(array_diff_key($value['unchanged'], $value['changed']));
    }

    /**
     * The value with the class that gives it, so what many pages share is judged as one.
     */
    private static function ownerOf(string $page, string $name): string
    {
        $owner = Reflector::of($page);

        if (! $owner->hasProperty($name)) {
            return "AppContextData.{$name}";
        }

        $parents = $owner->parent()->filter(static fn (Reflector $parent): bool => $parent->hasProperty($name));

        foreach ($parents as $parent) {
            return self::ownerOf($parent->name(), $name);
        }

        return "{$owner->shortName()}.{$name}";
    }
}
