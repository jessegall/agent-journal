<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\BusDispatchScan;
use Tests\Fixtures\BusDispatch\Commands\DispatchingHandler;
use Tests\Fixtures\BusDispatch\Listeners\RaiseFactListener;
use Tests\Fixtures\BusDispatch\Support\FactSendingSupport;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Tools\DispatchToYield;
use Tests\Architecture\TestCase;

/**
 * Bus code yields what it sends: a handler, a listener or a state never dispatches a fact or a command itself
 * through a dispatcher, the Event or Bus facade, or event(), and a support class never hands a fact to the bus's
 * result frames: it gives the fact back to the handler that yields it. It fails on every class it finds.
 */
#[TimeLimit(seconds: 45, reason: 'It parses every PHP file of the app and the domains.')]
final class BusDispatchTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/BusDispatch';

    private const string FIX = 'Yield the fact or the command instead; php tools/refactor dispatch-to-yield '
        .'--in=<folder> shows the change and --apply makes it. A support class gives its fact back to the handler, which '
        .'yields it.';

    public function test_a_dispatching_handler_listener_and_support_are_found_and_a_yielding_handler_is_not(): void
    {
        $this->assertSame(
            [DispatchingHandler::class, RaiseFactListener::class, FactSendingSupport::class],
            self::dispatchersIn([base_path(self::FIXTURES)]),
        );
    }

    public function test_the_tool_leaves_only_the_support_class_for_a_person(): void
    {
        $found = self::findingsAfterTool(new DispatchToYield(), BusDispatchScan::class, [self::FIXTURES]);

        $this->assertSame([FactSendingSupport::class], $found);
    }

    public function test_no_bus_code_dispatches_itself(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $this->assertNoResults(self::dispatchersIn($folders), self::FIX);
    }

    /**
     * Every class of bus code in these folders that dispatches itself, sorted.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function dispatchersIn(array $folders): array
    {
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(BusDispatchScan::class, $folders) as $classes) {
            $found = [...$found, ...$classes];
        }

        sort($found);

        return $found;
    }
}
