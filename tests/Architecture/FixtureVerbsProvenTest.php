<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\Reflector;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\CallScan;
use Tests\Architecture\Support\JournalCallScan;
use Tests\Support\Agents\TestAgent;
use Tests\Support\Agents\TestSession;
use Tests\Support\Assertions\Assert;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\Seeding\StateHandle;
use Tests\Support\Seeding\TestJournal;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every public verb of the test journal and of each domain's fixture objects is called by a test of the fixture
 * itself: the journal's in tests/Machinery/Seeding (or tests/Wire/Seeding for the real host's), a domain fixture's in the tests beside it, so no test leans on a
 * verb nobody proved; every verb of a subject the journal opens a scope on is called by some test.
 */
#[TimeLimit(seconds: 60, reason: 'It parses the seeding and fixture tests, and every test for the subjects.')]
final class FixtureVerbsProvenTest extends TestCase
{
    private const string HOW_TO_FIX = 'Prove each verb by a test of the fixture itself:';

    private const string REGISTRAR = 'FixtureCatalogue.php';

    /**
     * The subjects the test journal opens a scope on, each verb of which a test must use.
     */
    private const array SUBJECTS = [
        Assert::class,
        StateAssert::class,
        StateHandle::class,
        TestAgent::class,
        TestSession::class,
    ];

    public function test_every_fixture_verb_is_called_by_a_test_of_its_fixture(): void
    {
        $journalTests = [
            ...DomainFileReader::pathsMatching(base_path('tests/Machinery/Seeding/*Test.php')),
            ...DomainFileReader::pathsMatching(base_path('domain/*/tests/Machinery/Seeding/*Test.php')),
            ...DomainFileReader::pathsMatching(base_path('tests/Wire/Seeding/*Test.php')),
        ];
        $journalCalls = self::journalCallsIn($journalTests);
        $unproven = $this->unprovenOf(Reflector::of(TestJournal::class), $journalCalls);

        foreach (DomainFileReader::pathsMatching(base_path('domain/*/tests/Fixtures/*FixtureCatalogue.php')) as $file) {
            if (basename($file) === self::REGISTRAR) {
                continue;
            }

            $fixture = Reflector::find(self::classIn($file))->get();
            $fixtureCalls = self::calledIn(DomainFileReader::pathsMatching(dirname($file).'/*Test.php'));
            $unproven = [...$unproven, ...$this->unprovenOf($fixture, $fixtureCalls)];
        }

        $this->assertNoResults($unproven, self::HOW_TO_FIX);
    }

    public function test_every_verb_of_a_subject_the_journal_scopes_into_is_called_by_a_test(): void
    {
        $called = self::calledIn(self::everyTest());
        $unproven = [];

        foreach (self::SUBJECTS as $subject) {
            $type = Reflector::of($subject);
            $methods = array_filter(
                $type->methods(),
                fn (ReflectedMethod $method) => $method->isPublic()
                    && ! $method->isStatic()
                    && self::returnsItsSubject($method)
                    && ! in_array($method->name(), $called, true),
            );
            $verbs = array_values($methods);
            $unproven = [...$unproven, ...array_map(
                fn (ReflectedMethod $method) => $type->shortName().'::'.$method->name(),
                $verbs,
            )];
        }

        $this->assertNoResults($unproven, self::HOW_TO_FIX);
    }

    public function test_only_calls_on_the_journal_count_as_its_verbs(): void
    {
        $file = base_path('tests/Fixtures/JournalCalls/JournalCaller.php');
        $methods = array_column(ArchitectureTester::findings(JournalCallScan::class, [$file]), 'method');

        $this->assertEqualsCanonicalizing(['put', 'owner', 'idleAgent', 'run'], $methods);
    }

    /**
     * Whether the method is a verb of its subject: it hands the subject back.
     */
    private static function returnsItsSubject(ReflectedMethod $method): bool
    {
        return $method->returnType()
            ->map(fn (DeclaredType $type) => $type->isNamed() && in_array($type->name(), ['self', 'static'], true))
            ->getOrElse(false);
    }

    /**
     * Each method the tests call on the test journal itself, so a method of the same name on another object proves
     * nothing.
     *
     * @param  list<string>  $tests
     * @return list<string>
     */
    private static function journalCallsIn(array $tests): array
    {
        $called = [];

        foreach (ArchitectureTester::findingsByFile(JournalCallScan::class, $tests) as $calls) {
            $called = [...$called, ...array_column($calls, 'method')];
        }

        return array_values(array_unique($called));
    }

    /**
     * Each method name the tests call.
     *
     * @param  list<string>  $tests
     * @return list<string>
     */
    private static function calledIn(array $tests): array
    {
        $called = [];

        foreach (ArchitectureTester::findingsByFile(CallScan::class, $tests) as $calls) {
            $called = [...$called, ...array_column($calls, 'method')];
        }

        return array_values(array_unique($called));
    }

    /**
     * Each test file of the project and of every domain.
     *
     * @return list<string>
     */
    private static function everyTest(): array
    {
        $tests = [];

        foreach ([base_path('tests'), ...DomainFileReader::domainFolders('tests')] as $folder) {
            $files = DomainFileReader::filesUnder($folder);

            foreach ($files as $file) {
                if (str_ends_with($file->getFilename(), 'Test.php')) {
                    $tests[] = $file->getPathname();
                }
            }
        }

        sort($tests);

        return $tests;
    }

    /**
     * Each public method of the class, its traits' included, that none of the called methods names, as Class::method.
     *
     * @param  Reflector<object>  $type
     * @param  list<string>  $called
     * @return list<string>
     */
    private function unprovenOf(Reflector $type, array $called): array
    {
        $unproven = array_filter(
            $type->methods(),
            fn (ReflectedMethod $method) => $method->isPublic()
                && ! $method->isStatic()
                && ! str_starts_with($method->name(), '__')
                && ! in_array($method->name(), $called, true),
        );

        return array_values(array_map(
            fn (ReflectedMethod $method) => $type->shortName().'::'.$method->name(),
            $unproven,
        ));
    }

    /**
     * The fixture class a file under domain/<Domain>/tests/Fixtures declares, named from its folder and file.
     */
    private static function classIn(string $file): string
    {
        $domain = basename(dirname($file, 3));

        return 'Domain\\'.$domain.'\\Tests\\Fixtures\\'.basename($file, '.php');
    }
}
