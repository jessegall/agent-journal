<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use App\Deprecated\Domains\DomainRegistry;
use PHPUnit\Framework\TestCase;
use Tests\Architecture\Support\BoundaryReport;
use Tests\Architecture\Support\BoundaryValidator;
use Tests\Architecture\Support\NamesUsedAnywhere;
use Tests\Architecture\Support\NameType;
use Tests\Architecture\Support\NameUse;
use Tests\Architecture\Support\ProjectRootList;
use Tests\Architecture\Support\Violation;
use Tests\Architecture\Support\ViolationType;
use Tests\Fixtures\Boundary\Chat\ChatDomain;
use Tests\Fixtures\Boundary\Plans\PlansDomain;
use Tests\Fixtures\Boundary\Tasks\TasksDomain;
use Tests\Deprecated\Support\JudgesFixtureFiles;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

#[TimeLimit(seconds: 15, reason: 'It parses the project files it judges.')]
final class BoundaryValidatorTest extends TestCase
{
    use JudgesFixtureFiles;

    private const string FOUNDATION_REASON = 'uses Tests\Fixtures\Boundary\Chat\Message, but the core or the domain foundation does not require Chat';

    private const string REPORT_HEAD = 'Domain boundary violations (7):';

    private const string FORBIDDEN_LINE = '  tests/Deprecated/Fixtures/Boundary/Plans/UsesForbidden.php:7 uses Tests\\Fixtures\\Boundary\\Chat\\Message, but Plans does not require Chat';

    private const string REPORT_QUESTION = "Is the dependency right (add it to the Domain class, with the user's yes), "
        .'or is the code in the wrong domain?';

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function fixtureFiles(): iterable
    {
        yield 'allowed uses of every type' => ['Plans/UsesAllowed.php', []];
        yield 'the Plans domain class' => ['Plans/PlansDomain.php', []];
        yield 'the Tasks domain class' => ['Tasks/TasksDomain.php', []];
        yield 'a domain skill reading an undeclared domain' => ['Plans/Skills/PlanSkillReadingChat.php', [
            '7 uses Tests\Fixtures\Boundary\Chat\Message, but Plans does not require Chat',
            '16 uses Tests\Fixtures\Boundary\Chat\Message, but Plans does not require Chat',
        ]];
        yield 'every forbidden use with its reason' => ['Plans/UsesForbidden.php', [
            '7 uses Tests\Fixtures\Boundary\Chat\Message, but Plans does not require Chat',
            '8 uses Tests\Fixtures\Boundary\Outside\OutsideType, which is project code outside every domain',
            '9 uses Tests\Fixtures\Boundary\PlansExtra\PlanExtra, which is project code outside every domain',
            '18 uses Tests\Fixtures\Boundary\Chat\Message, but Plans does not require Chat',
            '18 uses Tests\Fixtures\Boundary\Outside\OutsideType, which is project code outside every domain',
            '18 uses Tests\Fixtures\Boundary\PlansExtra\PlanExtra, which is project code outside every domain',
            '18 uses tests\fixtures\boundary\chat\Message, but Plans does not require Chat',
        ]];
    }

    public function test_the_shared_location_can_use_no_domain(): void
    {
        $use = new NameUse(
            dirname(__DIR__, 2).'/app/Deprecated/Domains/DomainRegistry.php',
            3,
            'Tests\Fixtures\Boundary\Chat\Message',
            NameType::Type,
        );

        $violations = $this->validator()->violations([$use]);

        $this->assertCount(1, $violations);
        $this->assertSame(
            self::FOUNDATION_REASON,
            $violations[0]->reason(),
        );
    }

    public function test_the_core_can_use_no_domain(): void
    {
        $use = new NameUse(
            dirname(__DIR__, 2).'/app/Hooks/AgentStacks.php',
            3,
            'Tests\Fixtures\Boundary\Chat\Message',
            NameType::Type,
        );

        $this->assertCount(1, $this->validator()->violations([$use]));
    }

    public function test_a_domain_uses_the_core_and_its_events_without_declaring_it(): void
    {
        $uses = [
            new NameUse(
                $this->fixtureFolder().'/Plans/UsesAllowed.php',
                3,
                'App\Deprecated\Actors\Contracts\Actor',
                NameType::Type,
            ),
            new NameUse(
                $this->fixtureFolder().'/Plans/Listeners/HearsStateTypes.php',
                4,
                'App\Agents\Events\StateTypesRequested',
                NameType::Type,
            ),
        ];

        $this->assertSame([], $this->validator()->violations($uses));
    }

    public function test_a_domain_model_and_transaction_listener_use_the_exported_event_recording_pieces(): void
    {
        $files = [
            $this->fixtureFolder().'/Plans/Models/RecordingPlan.php',
            $this->fixtureFolder().'/Plans/Required/RequiredProgress.php',
        ];

        $this->assertSame([], $this->validator()->violations(NamesUsedAnywhere::usesIn($files, $this->roots())));
    }

    public function test_a_domain_names_a_core_event_only_in_a_listener(): void
    {
        $use = new NameUse(
            $this->fixtureFolder().'/Plans/UsesAllowed.php',
            4,
            'App\Agents\Events\StateTypesRequested',
            NameType::Type,
        );

        $actual = array_map(fn (Violation $violation) => $violation->type, $this->validator()->violations([$use]));
        $this->assertSame(
            [ViolationType::EventOutsideListener],
            $actual,
        );
    }

    public function test_every_class_of_a_required_domain_is_usable(): void
    {
        $use = new NameUse(
            $this->fixtureFolder().'/Plans/UsesAllowed.php',
            3,
            'Tests\Fixtures\Boundary\Tasks\TaskRecords',
            NameType::Type,
        );

        $this->assertSame([], $this->validator()->violations([$use]));
    }

    public function test_a_composition_file_names_only_what_it_composes(): void
    {
        $base = dirname(__DIR__, 2);
        $uses = [
            new NameUse("{$base}/bootstrap/domains.php", 4, ChatDomain::class, NameType::Import),
            new NameUse("{$base}/bootstrap/app.php", 5, 'Tests\Fixtures\Boundary\Chat\Message', NameType::Import),
            new NameUse("{$base}/config/auth.php", 6, 'App\States\AgentStacks', NameType::Import),
        ];

        $compositionViolations = $this->validator()->compositionViolations($uses, $base);
        $actual = array_map(
            fn ($violation) => [$violation->line, $violation->type, $violation->owner],
            $compositionViolations,
        );
        $this->assertSame(
            [[5, ViolationType::CompositionMisuse, 'Chat'], [6, ViolationType::CompositionMisuse, 'Core']],
            $actual,
        );
    }

    public function test_the_report_names_each_file_and_line_and_ends_with_the_question(): void
    {
        $file = $this->fixtureFolder().'/Plans/UsesForbidden.php';
        $violations = $this->validator()->violations(NamesUsedAnywhere::usesIn([$file], $this->roots()));
        $report = BoundaryReport::of(
            $violations,
            dirname($this->fixtureFolder(), 3),
        );

        $this->assertStringStartsWith(self::REPORT_HEAD, $report);
        $this->assertStringContainsString(
            self::FORBIDDEN_LINE,
            $report,
        );
        $this->assertStringEndsWith(
            self::REPORT_QUESTION,
            $report,
        );
    }

    /**
     * @return list<string>
     */
    private function violationLines(string $fixture): array
    {
        $uses = NamesUsedAnywhere::usesIn([$this->fixtureFolder().'/'.$fixture], $this->roots());

        $violations = $this->validator()->violations($uses);

        return array_map(
            fn ($violation) => "{$violation->line} {$violation->reason()}",
            $violations,
        );
    }

    private function validator(): BoundaryValidator
    {
        return new BoundaryValidator($this->registry()->all(), $this->roots());
    }

    private function registry(): DomainRegistry
    {
        return DomainRegistry::from([ChatDomain::class, TasksDomain::class, PlansDomain::class]);
    }

    private function roots(): ProjectRootList
    {
        return ProjectRootList::fromComposer(dirname(__DIR__, 2).'/composer.json');
    }

    private function fixtureFolder(): string
    {
        return dirname($this->registry()->get('Plans')->folder);
    }
}
