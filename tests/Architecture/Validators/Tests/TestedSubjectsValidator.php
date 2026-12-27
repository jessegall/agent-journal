<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Tests;

use App\Engine\Bus\Command;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Reflector;
use App\Engine\States\Attributes\State;
use App\Http\Pages\PageObject;
use App\Http\TerminalMenus\TerminalMenu;
use App\Mcp\JournalTool;
use Override;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Trait_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\TestCallReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every command, page, controller, listener, state, terminal menu and MCP tool of the engine and of each domain has a
 * test class that names it with #[TestSubject(<Class>::class)] in the owning test folder. The test of a page checks
 * what the page holds with assertInertia, and that of a controller sends it a request.
 *
 * @phpstan-type RebuiltDomain array{fact: 'domain', code: string, tests: string}
 * @phpstan-type Subject array{fact: 'subject', path: string, class: string, need: 'test'|'page'|'request'}
 * @phpstan-type Tested array{
 *     fact: 'tested',
 *     path: string,
 *     class: string,
 *     does: list<'page'|'request'>,
 *     calls: list<string>,
 *     traits: list<string>,
 * }
 * @phpstan-type Helper array{fact: 'helper', trait: string, page: list<string>, request: list<string>}
 *
 * @extends CodeValidator<RebuiltDomain|Subject|Tested|Helper>
 */
final readonly class TestedSubjectsValidator extends CodeValidator
{
    /**
     * The base classes whose children each need a test.
     */
    private const array SUBJECT_BASES = [Command::class, PageObject::class, JournalTool::class, TerminalMenu::class];

    /**
     * What the test of a page does.
     */
    private const string PAGE = 'page';

    /**
     * What the test of a controller does.
     */
    private const string REQUEST = 'request';

    /**
     * What the name of every controller ends with.
     */
    private const string CONTROLLER_ENDING = 'Controller';

    /**
     * The folder every listener sits in.
     */
    private const string LISTENER_FOLDER = '/Listeners/';

    /**
     * The folder the engine's code sits in.
     */
    private const string ENGINE_FOLDER = 'app/';

    /**
     * The folder a domain's code sits in.
     */
    private const string CODE_FOLDER = 'src';

    /**
     * The folder under tests that holds the fixtures of the rules and tools, which no project test is.
     */
    private const string FIXTURES_FOLDER = 'Fixtures';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'tested-subjects:5';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [...parent::paths(), ...self::domainFolders('tests'), ...self::engineTestFolders()];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = ltrim(substr($file->path, strlen(base_path())), '/');
        $facts = [];

        foreach ($file->reflectors() as $reflector) {
            if (self::isDomainClass($reflector, $relative)) {
                $facts[] = self::domainFact($relative);
            }

            if (self::needsTest($reflector, $relative)) {
                $facts[] = [
                    'fact' => 'subject',
                    'path' => $relative,
                    'class' => $reflector->name(),
                    'need' => self::needOf($reflector->name()),
                ];
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            array_push($facts, ...self::testedFactsOf($class, $relative));
        }

        foreach (NodeIndex::findInstanceOf($file->statements, Trait_::class) as $trait) {
            array_push($facts, ...self::helperFactsOf($trait));
        }

        return $facts;
    }

    /**
     * @param  array<string, list<RebuiltDomain|Subject|Tested|Helper>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $domains = [];
        $subjects = [];
        $tests = [];
        $helpers = [];

        foreach ($all as $fact) {
            match ($fact['fact']) {
                'domain' => $domains[] = $fact,
                'subject' => $subjects[] = $fact,
                'tested' => $tests[$fact['class']][] = $fact,
                'helper' => $helpers[$fact['trait']] = $fact,
            };
        }

        $findings = [];

        foreach ($subjects as $subject) {
            $domain = self::domainOf($subject, $domains);
            $isEngineSubject = str_starts_with($subject['path'], self::ENGINE_FOLDER);

            if ($domain->isDefined() || $isEngineSubject) {
                $named = $tests[$subject['class']] ?? [];

                array_push($findings, ...self::findingsOf($subject, $named, $domain));
                array_push($findings, ...self::missingWorkOf($subject, $named, $helpers));
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Write the test of each command, page, controller, listener, state, terminal menu and MCP tool, named '
            .'with #[TestSubject(<Class>::class)], in its domain\'s tests folder. The test of a page reads it with '
            .'assertInertia, and that of a controller sends it a request, once allowed and once refused.';
    }

    /**
     * The test folders of the engine and the app: every folder under tests but the fixtures.
     *
     * @return list<string>
     */
    private static function engineTestFolders(): array
    {
        $folders = self::pathsMatching(base_path('tests/*'));

        return array_values(array_filter($folders, self::isProjectTestFolder(...)));
    }

    /**
     * Whether the folder under tests holds tests of the project rather than fixtures.
     */
    private static function isProjectTestFolder(string $folder): bool
    {
        return basename($folder) !== self::FIXTURES_FOLDER;
    }

    /**
     * Whether the class is a domain's class: it fills in the Domain contract and sits in the domain's code folder.
     *
     * @param  Reflector<object>  $reflector
     * @param  string  $relative
     * @return bool
     */
    private static function isDomainClass(Reflector $reflector, string $relative): bool
    {
        $isDomain = ParsedFile::matchesType($reflector->name(), Domain::class) && ! $reflector->isInterface();

        return $isDomain && basename(dirname($relative)) === self::CODE_FOLDER;
    }

    /**
     * The code folder and the tests folder of the domain whose class sits at the path.
     *
     * @param  string  $relative
     * @return RebuiltDomain
     */
    private static function domainFact(string $relative): array
    {
        $code = dirname($relative);

        return [
            'fact' => 'domain',
            'code' => "{$code}/",
            'tests' => dirname($code).'/tests/',
        ];
    }

    /**
     * Whether the class is a concrete command, page, controller, MCP tool, terminal menu, state or listener.
     *
     * @param  Reflector<object>  $reflector
     * @param  string  $relative
     * @return bool
     */
    private static function needsTest(Reflector $reflector, string $relative): bool
    {
        if (! $reflector->isClass() || $reflector->isAbstract()) {
            return false;
        }

        $isListener = str_contains("/{$relative}", self::LISTENER_FOLDER);
        $isController = str_ends_with($reflector->name(), self::CONTROLLER_ENDING);

        return $isListener || $isController || $reflector->hasAttribute(State::class) || array_any(
            self::SUBJECT_BASES,
            static fn (string $base): bool => ParsedFile::matchesType($reflector->name(), $base),
        );
    }

    /**
     * What the test of the class has to do beside naming it.
     *
     * @return 'test'|'page'|'request'
     */
    private static function needOf(string $class): string
    {
        return match (true) {
            ParsedFile::matchesType($class, PageObject::class) => self::PAGE,
            str_ends_with($class, self::CONTROLLER_ENDING) => self::REQUEST,
            default => 'test',
        };
    }

    /**
     * The subject the test class names.
     *
     * @param  Class_  $class
     * @param  string  $relative
     * @return list<Tested>
     */
    private static function testedFactsOf(Class_ $class, string $relative): array
    {
        if ($class->isAbstract() || $class->isAnonymous()) {
            return [];
        }

        $facts = [];

        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                foreach (self::testedClassOf($attribute) as $tested) {
                    $facts[] = [
                        'fact' => 'tested',
                        'path' => $relative,
                        'class' => $tested,
                        'does' => array_keys(array_filter([
                            self::PAGE => TestCallReader::checksPage($class),
                            self::REQUEST => TestCallReader::sendsRequest($class),
                        ])),
                        'calls' => TestCallReader::ownCallsIn($class),
                        'traits' => TestCallReader::traitsOf($class),
                    ];
                }
            }
        }

        return $facts;
    }

    /**
     * The methods of a trait for tests that check a page or send a request; nothing for a trait without them.
     *
     * @param  Trait_  $trait
     * @return list<Helper>
     */
    private static function helperFactsOf(Trait_ $trait): array
    {
        $page = TestCallReader::methodsOf($trait, TestCallReader::checksPage(...));
        $request = TestCallReader::methodsOf($trait, TestCallReader::sendsRequest(...));

        if ($page === [] && $request === []) {
            return [];
        }

        return [
            [
                'fact' => 'helper',
                'trait' => $trait->namespacedName->toString(),
                self::PAGE => $page,
                self::REQUEST => $request,
            ],
        ];
    }

    /**
     * The class the attribute names as the subject; none for a script or any other attribute.
     *
     * @param  Attribute  $attribute
     * @return Option<string>
     */
    private static function testedClassOf(Attribute $attribute): Option
    {
        $isTestAttribute = $attribute->name->toString() === TestSubject::class;
        $value = $attribute->args[0]->value ?? null;

        if (! $isTestAttribute || ! $value instanceof ClassConstFetch) {
            return None::create();
        }

        $namesClass = $value->name instanceof Identifier && strtolower($value->name->toString()) === 'class';

        if (! $namesClass || ! $value->class instanceof Name) {
            return None::create();
        }

        return new Some($value->class->toString());
    }

    /**
     * The domain whose code folder holds the subject; none for a subject outside every domain.
     *
     * @param  Subject  $subject
     * @param  list<RebuiltDomain>  $domains
     * @return Option<RebuiltDomain>
     */
    private static function domainOf(array $subject, array $domains): Option
    {
        foreach ($domains as $domain) {
            if (str_starts_with($subject['path'], $domain['code'])) {
                return new Some($domain);
            }
        }

        return None::create();
    }

    /**
     * What the subject misses to have a named test in its domain's tests folder.
     *
     * @param  Subject  $subject
     * @param  list<Tested>  $tests  the tests that name the subject
     * @param  Option<RebuiltDomain>  $domain
     * @return list<string>
     */
    private static function findingsOf(array $subject, array $tests, Option $domain = new None()): array
    {
        $start = "{$subject['path']}\t{$subject['class']}\t";

        if ($tests === []) {
            return ["{$start}no test names it as its #[TestSubject]"];
        }

        $findings = [];

        foreach ($domain as $owner) {
            if (! self::isTestedIn($tests, $owner['tests'])) {
                $findings[] = "{$start}tested outside {$owner['tests']}";
            }
        }

        return $findings;
    }

    /**
     * What none of the tests of a page or a controller does; nothing for another subject, or for one without a test.
     *
     * @param  Subject  $subject
     * @param  list<Tested>  $tests  the tests that name the subject
     * @param  array<string, Helper>  $helpers  by trait
     * @return list<string>
     */
    private static function missingWorkOf(array $subject, array $tests, array $helpers): array
    {
        $need = $subject['need'];

        if ($tests === [] || $need === 'test') {
            return [];
        }

        foreach ($tests as $test) {
            if (in_array($need, $test['does'], true) || self::isDoneByHelper($need, $test, $helpers)) {
                return [];
            }
        }

        $missing = $need === self::PAGE ? 'no test reads it with assertInertia' : 'no test sends it a request';

        return ["{$subject['path']}\t{$subject['class']}\t{$missing}"];
    }

    /**
     * Whether the test calls a method of one of its traits that does the work.
     *
     * @param  'page'|'request'  $need
     * @param  Tested  $test
     * @param  array<string, Helper>  $helpers  by trait
     * @return bool
     */
    private static function isDoneByHelper(string $need, array $test, array $helpers): bool
    {
        return array_any(
            $test['traits'],
            static fn (string $trait): bool => array_intersect($helpers[$trait][$need] ?? [], $test['calls']) !== [],
        );
    }

    /**
     * Whether one of the tests sits in the folder.
     *
     * @param  list<Tested>  $tests
     * @param  string  $folder
     * @return bool
     */
    private static function isTestedIn(array $tests, string $folder): bool
    {
        foreach ($tests as $test) {
            if (str_starts_with($test['path'], $folder)) {
                return true;
            }
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            private const string FIXTURES = 'tests/Fixtures/TestedSubjects';

            private const string SUBJECT_NAMESPACE = 'Tests\\Fixtures\\TestedSubjects\\src\\';

            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                $untestedCommand = self::FIXTURES."/src/Commands/LoneCommand.php\t"
                    .self::SUBJECT_NAMESPACE."Commands\\LoneCommand\tno test names it as its #[TestSubject]";

                $untestedListener = self::FIXTURES."/src/Listeners/LoneListener.php\t"
                    .self::SUBJECT_NAMESPACE."Listeners\\LoneListener\tno test names it as its #[TestSubject]";

                $outsideDomain = self::FIXTURES."/src/Commands/StrayCommand.php\t"
                    .self::SUBJECT_NAMESPACE."Commands\\StrayCommand\ttested outside ".self::FIXTURES.'/tests/';

                $pages = self::FIXTURES.'/src/Http/Pages/';
                $controllers = self::FIXTURES.'/src/Http/Controllers/';
                $web = self::SUBJECT_NAMESPACE.'Http\\';

                $untestedController = "{$controllers}LoneController.php\t{$web}Controllers\\LoneController\t"
                    .'no test names it as its #[TestSubject]';

                $uncalledController = "{$controllers}UncalledController.php\t{$web}Controllers\\UncalledController\t"
                    .'no test sends it a request';

                $untestedPage = "{$pages}LonePage.php\t{$web}Pages\\LonePage\tno test names it as its #[TestSubject]";
                $unreadPage = "{$pages}UnreadPage.php\t{$web}Pages\\UnreadPage\tno test reads it with assertInertia";

                return [
                    new FixtureCase(
                        'a subject without a test in its domain is found, and so is a page or controller its test skips',
                        [self::FIXTURES],
                        [
                            $untestedCommand,
                            $outsideDomain,
                            $untestedController,
                            $uncalledController,
                            $untestedPage,
                            $unreadPage,
                            $untestedListener,
                        ],
                    ),
                ];
            }
        };
    }
}
