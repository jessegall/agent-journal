<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use Tests\Support\Attributes\WalkerTest;

/**
 * Every event the live data of a page listens for changes that data: each one is made to happen in the records of the page, and
 * the data is compared before and after. One that never changes it only has the browser load the same again.
 */
#[WalkerTest]
final class PageReloadTest extends PageTestCase
{
    use JudgesIdleReloads;
    use KnownIdleReloads;
    use MakesPageEvents;
    use MakesPageRecords;

    /**
     * How many tests the events of a page are divided over, for the pages that listen for too many for one.
     */
    private const array TESTS = [
        'accounts' => 6,
        'artifacts' => 2,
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
        'chats/{inbox}/subagents/{record}' => 6,
        'chats/{inbox}/subagents/{record}/chat' => 2,
        'chats/{inbox}/tasks' => 5,
        'chats/{inbox}/tasks/{record}' => 6,
        'chats/{inbox}/terminal' => 3,
        'agents/{agent}' => 3,
        'books' => 3,
        'books/{book}' => 3,
        'projects/{project}' => 4,
        'settings/processes' => 3,
        'scripts/{script}/chat/{inbox}' => 6,
        'settings/machines/{machine}' => 6,
        'images/{image}' => 2,
        'plans' => 2,
        'profiles/{profile}' => 2,
        'tasks' => 2,
        'tasks/{task}' => 5,
    ];

    /**
     * How many tests the events of the page are divided over.
     */
    protected static function partCountOf(string $address): int
    {
        return self::TESTS[$address] ?? 1;
    }

    /**
     * The reloads known to be idle on the page.
     *
     * @param  string  $address
     * @return array<string, string>
     */
    protected static function knownIdleOf(string $address): array
    {
        return self::KNOWN_IDLE[$address] ?? [];
    }

    /**
     * Fails, as every event a page of the journal listens for is made to happen.
     */
    private function noteNotHappened(PageEvent $event): void
    {
        $this->fail("Nothing in MakesPageEvents makes {$event->name} happen.");
    }
}
