<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Http\AppContext\Resolvers\MenuReplyResolver;
use App\Http\Dialogs\OpenDialogReader;
use App\Http\Screens\CardObject;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PageActions\PageActionReader;

/**
 * Opens each dialog, floating card and menu the pages of a test offer, as the browser does, and refuses one that brings
 * more than its own content.
 */
trait OpensOverPages
{
    /**
     * How many tests the openings of a page are divided over, so none of them makes them all.
     */
    private const int TESTS = 6;

    /**
     * The most bytes of its own content that may be what the page has already.
     */
    private const int MOST_REPEATED_BYTES = 200;

    /**
     * The dialogs a page names without their record, which the browser adds for what was clicked.
     */
    private const array OPENED_FOR_WHAT_IS_CLICKED = ['chat.mark-dialog'];

    /**
     * What Inertia sends with every reload, whatever it names.
     */
    private const array ALWAYS_SENT = ['errors', 'chatId'];

    /**
     * The names of the values that were read by an opening.
     *
     * @var array<string, true>
     */
    private static array $read = [];

    /**
     * How many tests of a page ran.
     */
    private static int $ran = 0;

    /**
     * Each page, once for each test its openings are divided over.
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
    public function test_opening_over_a_page_brings_only_what_opens(string $address, int $test): void
    {
        self::$ran++;

        $this->openJournal($address);

        // A refused opening is a finding with its status, not the end of the test.
        $this->withExceptionHandling();

        $records = [];
        $url = $this->addressWith($address, $records);

        // A step that is over, or one for who is signed in, shows no page to open anything on.
        if ($this->get($url)->isRedirect()) {
            $this->addToAssertionCount(1);

            return;
        }

        $page = $this->openWhole($url);
        $findings = [];

        foreach ($this->openingsOf($page) as $place => $opening) {
            if ($place % self::TESTS === $test) {
                $findings = [...$findings, ...$this->findingsOfOpening($page, ...$opening)];
            }
        }

        $this->assertSame([], $findings);
    }

    /**
     * Runs after the pages: a test that opens nothing would pass whatever opening brings.
     */
    public function test_dialogs_cards_and_menus_were_opened(): void
    {
        if (self::$ran < iterator_count(self::dividedPages())) {
            $this->markTestSkipped('Only some of the pages were opened.');
        }

        $read = array_keys(self::$read);

        sort($read);

        $this->assertSame(self::OPENED_HERE, $read);
    }

    /**
     * What the page can open: the name of the value each reads, the address with its query and its headers.
     *
     * @param  array<string, mixed>  $page
     * @return list<array{string, string, array<string, string>}>
     */
    private function openingsOf(array $page): array
    {
        $menus = [];

        foreach (PageActionReader::menuMarksIn(self::withoutHeldMenus($page['props'])) as $mark) {
            $query = http_build_query([
                MenuReplyResolver::TARGET => $mark,
                MenuReplyResolver::OPENING => 'opening',
            ]);

            $separator = str_contains($page['url'], '?') ? '&' : '?';

            $menus[] = ['menuReply', "{$page['url']}{$separator}{$query}", []];
        }

        return [...$menus, ...$this->cardsOf($page), ...self::dialogsIn($page['props'], $page['url'])];
    }

    /**
     * The values without the mark of a menu that stands beside it already, which the browser opens without a read.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    private static function withoutHeldMenus(array $values): array
    {
        if (($values['menu'] ?? null) !== null) {
            unset($values['contextMenu']);
        }

        return array_map(
            static fn (mixed $value): mixed => is_array($value) ? self::withoutHeldMenus($value) : $value,
            $values,
        );
    }

    /**
     * The floating cards of the page, which it reads only once one opens.
     *
     * @param  array<string, mixed>  $page
     * @return list<array{string, string, array<string, string>}>
     */
    private function cardsOf(array $page): array
    {
        $read = $this->reload($page, CardObject::CONTENTS, $page['url'])->assertOk()->json('props');
        $names = array_keys($read[CardObject::CONTENTS] ?? []);

        return array_map(
            static fn (string $key): array => [CardObject::CONTENTS.".{$key}", $page['url'], []],
            $names,
        );
    }

    /**
     * The dialogs anywhere in the values that are read once they open.
     *
     * @param  array<array-key, mixed>  $values
     * @param  string  $url
     * @return list<array{string, string, array<string, string>}>
     */
    private static function dialogsIn(array $values, string $url): array
    {
        $dialogs = [];

        $isNamed = isset($values['key']) && is_array($values['component'] ?? null) && array_key_exists('recordId', $values);

        if ($isNamed && self::isOpenedAsItStands($values)) {
            $headers = array_filter([
                'X-Journal-Dialog' => $values['key'],
                'X-Journal-Record' => $values['recordId'],
            ]);

            $dialogs[] = [OpenDialogReader::VALUE_NAME, $url, $headers];
        }

        foreach ($values as $value) {
            if (is_array($value)) {
                $dialogs = [...$dialogs, ...self::dialogsIn($value, $url)];
            }
        }

        return array_values(array_unique($dialogs, SORT_REGULAR));
    }

    /**
     * Whether the browser reads the dialog with the reference as the page names it.
     *
     * @param  array<array-key, mixed>  $reference
     * @return bool
     */
    private static function isOpenedAsItStands(array $reference): bool
    {
        return $reference['recordId'] !== null
            || ! in_array($reference['key'], self::OPENED_FOR_WHAT_IS_CLICKED, true);
    }

    /**
     * What is wrong with what the opening brought: a value of the page beside its own, or much that the page has.
     *
     * @param  array<string, mixed>  $page
     * @param  string  $name
     * @param  string  $url
     * @param  array<string, string>  $headers
     * @return list<string>
     */
    private function findingsOfOpening(array $page, string $name, string $url, array $headers): array
    {
        $this->withHeaders($headers);

        self::$read[explode('.', $name)[0]] = true;

        $response = $this->reload($page, $name, $url);
        $label = trim("{$name} ".implode(' ', $headers));

        if ($response->status() !== 200) {
            $why = strtok((string) $response->exception?->getMessage(), "\n");

            return ["{$label} fails with {$response->status()} {$why}"];
        }

        $sent = $response->json('props');
        $root = explode('.', $name)[0];
        $findings = [];

        foreach (array_diff_key($sent, array_flip([$root, ...self::ALWAYS_SENT])) as $other => $value) {
            $findings[] = "{$label} brings {$other} too, ".self::bytesOf($value).' bytes';
        }

        $content = data_get($sent, $name);
        $held = self::partsOf($page['props']);

        // A menu is read fresh when it opens, also one the page holds for another place.
        $compared = is_array($content) && $root !== 'menuReply' ? self::partsOf($content) : [];

        foreach ($compared as $part => $value) {
            $same = array_search($value, $held, true);

            if ($same !== false && self::bytesOf($value) > self::MOST_REPEATED_BYTES) {
                $findings[] = "{$label} brings {$part} again, which the page has as {$same}, ".self::bytesOf($value).' bytes';
            }
        }

        return $findings;
    }

    /**
     * The values and the fields of each, by their names.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<string, mixed>
     */
    private static function partsOf(array $values): array
    {
        $parts = [];

        foreach ($values as $name => $value) {
            $parts[$name] = $value;

            foreach (is_array($value) && ! array_is_list($value) ? $value : [] as $field => $part) {
                $parts["{$name}.{$field}"] = $part;
            }
        }

        return $parts;
    }

    /**
     * @param  mixed  $value
     * @return int
     */
    private static function bytesOf(mixed $value): int
    {
        return strlen((string) json_encode($value));
    }
}
