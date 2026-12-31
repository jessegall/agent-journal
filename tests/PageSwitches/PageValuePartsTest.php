<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\WalkerTest;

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
    use JudgesValueParts;
    use MakesPageEvents;
    use MakesPageRecords;

    /**
     * The same, for the pages that listen for too many events for that.
     */
    private const array TESTS = [
        'chats/{inbox}' => 40,
        'chats/{inbox}/plans/{record}' => 8,
        'chats/{inbox}/subagents/{record}' => 8,
        'chats/{inbox}/tasks/{record}' => 8,
        'images/{image}' => 8,
        'plans/{plan}' => 8,
        'projects/{project}' => 8,
        'scripts/{script}/chat/{inbox}' => 8,
        'tasks/{task}' => 8,
    ];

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
     * How many tests the events of the page are divided over.
     */
    protected static function partCountOf(string $address): int
    {
        return self::TESTS[$address] ?? self::MOST_TESTS;
    }
}
