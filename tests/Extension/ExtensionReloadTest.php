<?php

declare(strict_types=1);

namespace Tests\Extension;

use Generator;
use Override;
use Tests\PageSwitches\JudgesIdleReloads;
use Tests\PageSwitches\MakesPageEvents;
use Tests\PageSwitches\PageEvent;
use Tests\PageSwitches\PageTestCase;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\Extensions\MakesExtensionWorld;
use Tests\Support\Extensions\Unreached;

/**
 * Every event the live data of a page of the extension listens for changes that data.
 */
#[WalkerTest]
final class ExtensionReloadTest extends PageTestCase
{
    use JudgesIdleReloads;
    use MakesExtensionWorld;
    use MakesPageEvents;

    /**
     * How many tests the events of a page are divided over.
     */
    private const int TESTS_OF_A_PAGE = 4;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function opens(string $address): bool
    {
        return isset(self::pagesByAddress()[$address]);
    }

    /**
     * @param  string  $address
     * @return int
     */
    protected static function partCountOf(string $address): int
    {
        return self::TESTS_OF_A_PAGE;
    }

    /**
     * @param  string  $address
     * @return array<string, string>
     */
    protected static function knownIdleOf(string $address): array
    {
        return [];
    }

    /**
     * Runs each command of the extension: an event of the journal cannot be aimed at a record of the extension.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function happeningsOf(PageEvent $event): Generator
    {
        foreach ($this->commandsToRun() as $command) {
            foreach (['', '?'] as $ending) {
                if ($this->runCommand($command, 0, $ending)) {
                    yield class_basename($command).$ending;
                }
            }
        }
    }

    /**
     * @param  PageEvent  $event
     * @return void
     */
    private function noteNotHappened(PageEvent $event): void
    {
        Unreached::note($event->name, 'no command of the extension raises it');
    }

    /**
     * @param  string  $address
     * @param  string  $name
     * @return bool
     */
    private function judgesValue(string $address, string $name): bool
    {
        return $this->declaresValue($address, $name);
    }
}
