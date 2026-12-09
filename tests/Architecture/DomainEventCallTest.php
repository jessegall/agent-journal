<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Domains\DomainRegistry;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\BoundaryReport;
use Tests\Architecture\Support\BoundaryValidator;
use Tests\Architecture\Support\EventCallScan;
use Tests\Architecture\Support\ProjectRootList;
use Tests\Architecture\Support\Violation;
use Tests\Architecture\Support\ViolationType;
use Tests\Fixtures\Boundary\EventCalls\Plans\Events\PlanStarted;
use Tests\Fixtures\Boundary\EventCalls\Plans\PlansDomain;
use Tests\Fixtures\Boundary\EventCalls\Tasks\TasksDomain;
use Tests\Support\JudgesFixtureFiles;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Events are named by their class and raised only by their owner, by every form the scan can see.
 * It does not see a received event re-raised through a copied variable or from another method,
 * and a string passed to ->dispatch() on an injected dispatcher, which cannot be told from a job.
 */
#[TimeLimit(seconds: 15, reason: 'It parses every PHP file of the project.')]
final class DomainEventCallTest extends TestCase
{
    use JudgesFixtureFiles;

    /**
     * @return iterable<string, array{string, list<list<int|string|ViolationType>>}>
     */
    public static function fixtures(): iterable
    {
        $closed = 'task.closed';
        $byHand = ViolationType::ListenerRegisteredByHand;
        $byString = ViolationType::StringEventName;

        yield 'string names where only an event can stand' => ['Plans/Actions/StringEvent.php', [
            [16, $byString, $closed],
            [17, $byString, $closed],
            [18, $byString, "['{$closed}']"],
            [19, $byString, $closed],
            [20, $byString, $closed],
        ]];

        yield 'an action raising its own events by class' => ['Plans/Actions/ClassEvent.php', [
            [16, $byHand, PlanStarted::class],
        ]];

        yield 'a listener receiving an event by class' => ['Plans/Listeners/QuietListener.php', []];

        yield 'listeners registered by hand' => ['Plans/Providers/RegistersByHand.php', [
            [16, $byHand, PlanStarted::class],
            [17, $byString, 'plans.*'],
            [17, $byHand, 'plans.*'],
            [22, $byHand, 'an event subscriber'],
        ]];
    }

    public function test_a_listener_passing_on_its_event_fails(): void
    {
        $this->assertSame(
            [[13, ViolationType::ReRaisedReceivedEvent, '$event']],
            $this->violationLines('Plans/Listeners/PassOnEvent.php'),
        );
    }

    public function test_raising_another_domain_event_by_its_class_fails(): void
    {
        $this->assertSame(
            [[14, ViolationType::ReRaisedEvent, 'Tests\\Fixtures\\Boundary\\EventCalls\\Tasks\\Events\\TaskClosed', 'Tasks']],
            $this->violationLines('Plans/Listeners/DispatchByClass.php'),
        );
    }

    public function test_a_domain_raising_a_core_event_fails(): void
    {
        $this->assertSame(
            [[14, ViolationType::ReRaisedEvent, 'App\Agents\Events\StateTypesRequested', 'Core']],
            $this->violationLines('Plans/Listeners/RaisesCoreRequest.php'),
        );
    }

    public function test_no_domain_of_the_real_app_names_or_raises_an_event_it_can_not(): void
    {
        $registry = $this->app->make(DomainRegistry::class);
        $folders = [app_path(), ...DomainFileReader::domainCode()];
        $calls = ArchitectureTester::findings(EventCallScan::class, DomainFileReader::in($folders));

        $violations = $this->validator($registry)->eventCallViolations($calls);

        $this->assertNoResults($violations, BoundaryReport::of($violations, base_path()));
    }

    /**
     * Each violation's line, type and subject, and the owner of a raised event.
     *
     * @return list<list<int|string|ViolationType>>
     */
    private function violationLines(string $fixture): array
    {
        $registry = DomainRegistry::from([TasksDomain::class, PlansDomain::class]);
        $file = dirname($registry->get('Tasks')->folder).'/'.$fixture;

        return array_map(
            fn (Violation $violation) => $violation->type === ViolationType::ReRaisedEvent
                ? $violation->key()
                : [$violation->line, $violation->type, $violation->subject],
            $this->validator($registry)->eventCallViolations(ArchitectureTester::findings(EventCallScan::class, [$file])),
        );
    }

    private function validator(DomainRegistry $registry): BoundaryValidator
    {
        return new BoundaryValidator(
            $registry->all(),
            ProjectRootList::fromComposer(base_path('composer.json')),
        );
    }
}
