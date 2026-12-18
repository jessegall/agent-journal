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
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\Attributes\ToolTest;
use App\Http\Pages\PageObject;
use App\Http\TerminalMenus\TerminalMenu;
use App\Mcp\JournalTool;
use Override;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Tests\TypedTestAttributeWriter;

/**
 * Every command, page, listener, state, terminal menu and MCP tool of the engine and of each domain has a test class
 * that names it with the test attribute of its type, such as #[CommandTest(<Class>::class)], and a domain's subject is
 * tested in that domain's tests folder. Each finding is "path<TAB>class<TAB>what is missing".
 *
 * @phpstan-type RebuiltDomain array{fact: 'domain', code: string, tests: string}
 * @phpstan-type Subject array{fact: 'subject', path: string, class: string, attribute: string}
 * @phpstan-type Tested array{fact: 'tested', path: string, class: string, attribute: string}
 *
 * @extends CodeValidator<RebuiltDomain|Subject|Tested>
 */
final readonly class TestedSubjectsValidator extends CodeValidator
{
    /**
     * The test attribute of each base class a subject extends.
     */
    public const array BASE_ATTRIBUTES = [
        Command::class => CommandTest::class,
        PageObject::class => PageTest::class,
        JournalTool::class => ToolTest::class,
        TerminalMenu::class => TerminalMenuTest::class,
    ];

    /**
     * The attribute that marks a class as a state.
     */
    public const string STATE_ATTRIBUTE = State::class;

    /**
     * The test attribute of a state.
     */
    public const string STATE_TEST_ATTRIBUTE = StateTest::class;

    /**
     * The folder every listener sits in.
     */
    public const string LISTENER_FOLDER = '/Listeners/';

    /**
     * The test attribute of a listener.
     */
    public const string LISTENER_TEST_ATTRIBUTE = ListenerTest::class;

    /**
     * The test attributes for every other class a test proves.
     */
    public const array GENERAL_ATTRIBUTES = [
        Tests::class,
        EngineTest::class,
    ];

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
        return 'tested-subjects:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            ...parent::paths(),
            ...self::domainFolders('tests'),
            ...self::engineTestFolders(),
        ];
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

            foreach (self::subjectAttributeOf($reflector, $relative) as $attribute) {
                $facts[] = [
                    'fact' => 'subject',
                    'path' => $relative,
                    'class' => $reflector->name(),
                    'attribute' => $attribute,
                ];
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            array_push($facts, ...self::testedFactsOf($class, $relative));
        }

        return $facts;
    }

    /**
     * @param  array<string, list<RebuiltDomain|Subject|Tested>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $domains = [];
        $subjects = [];
        $tests = [];

        foreach ($all as $fact) {
            match ($fact['fact']) {
                'domain' => $domains[] = $fact,
                'subject' => $subjects[] = $fact,
                'tested' => $tests[$fact['class']][] = $fact,
            };
        }

        $findings = [];

        foreach ($subjects as $subject) {
            $domain = self::domainOf($subject, $domains);
            $isEngineSubject = str_starts_with($subject['path'], self::ENGINE_FOLDER);

            if ($domain->isDefined() || $isEngineSubject) {
                array_push($findings, ...self::findingsOf($subject, $tests[$subject['class']] ?? [], $domain));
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
        return 'Write the test of each command, page, listener, state, terminal menu and MCP tool, named with the '
            .'attribute of its type such as #[CommandTest(<Class>::class)], in its domain\'s tests folder. Fix the '
            .'attributes with php tools/refactor typed-test-attributes --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new TypedTestAttributeWriter();
    }

    /**
     * Every typed test attribute and every general one: the attributes a test class names its subject with.
     *
     * @return list<string>
     */
    public static function testAttributes(): array
    {
        return [
            ...array_values(self::BASE_ATTRIBUTES),
            self::STATE_TEST_ATTRIBUTE,
            self::LISTENER_TEST_ATTRIBUTE,
            ...self::GENERAL_ATTRIBUTES,
        ];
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
     * The test attribute of the class's type when it is a concrete command, page, MCP tool, terminal menu, state or
     * listener; none for any other class.
     *
     * @param  Reflector<object>  $reflector
     * @param  string  $relative
     * @return Option<string>
     */
    private static function subjectAttributeOf(Reflector $reflector, string $relative): Option
    {
        if (! $reflector->isClass() || $reflector->isAbstract()) {
            return None::create();
        }

        foreach (self::BASE_ATTRIBUTES as $base => $attribute) {
            if (ParsedFile::matchesType($reflector->name(), $base)) {
                return new Some($attribute);
            }
        }

        if ($reflector->hasAttribute(self::STATE_ATTRIBUTE)) {
            return new Some(self::STATE_TEST_ATTRIBUTE);
        }

        $path = "/{$relative}";

        if (str_contains($path, self::LISTENER_FOLDER)) {
            return new Some(self::LISTENER_TEST_ATTRIBUTE);
        }

        return None::create();
    }

    /**
     * The subjects the test class names with a test attribute, each with the attribute that names it.
     *
     * @param  Class_  $class
     * @param  string  $relative
     * @return list<Tested>
     */
    private static function testedFactsOf(Class_ $class, string $relative): array
    {
        $facts = [];

        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                foreach (self::testedClassOf($attribute) as $tested) {
                    $facts[] = [
                        'fact' => 'tested',
                        'path' => $relative,
                        'class' => $tested,
                        'attribute' => $attribute->name->toString(),
                    ];
                }
            }
        }

        return $facts;
    }

    /**
     * The class a test attribute names; none for any other attribute.
     *
     * @param  Attribute  $attribute
     * @return Option<string>
     */
    private static function testedClassOf(Attribute $attribute): Option
    {
        $isTestAttribute = in_array($attribute->name->toString(), self::testAttributes(), true);
        $value = $attribute->args[0]->value ?? null;

        if (! $isTestAttribute || ! $value instanceof ClassConstFetch || ! $value->class instanceof Name) {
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
     * What the subject misses: a test, a test named with the attribute of its type, or a test in its domain's tests
     * folder.
     *
     * @param  Subject  $subject
     * @param  list<Tested>  $tests  the tests that name the subject
     * @param  Option<RebuiltDomain>  $domain
     * @return list<string>
     */
    private static function findingsOf(array $subject, array $tests, Option $domain = new None()): array
    {
        $expected = class_basename($subject['attribute']);
        $start = "{$subject['path']}\t{$subject['class']}\t";

        if ($tests === []) {
            return [
                "{$start}no test named with #[{$expected}]",
            ];
        }

        $findings = [];
        $attributes = array_unique(array_column($tests, 'attribute'));

        if (! in_array($subject['attribute'], $attributes, true)) {
            $used = implode(', ', array_map(self::attributeText(...), $attributes));

            $findings[] = "{$start}named with {$used}, not #[{$expected}]";
        }

        foreach ($domain as $owner) {
            if (! self::isTestedIn($tests, $owner['tests'])) {
                $findings[] = "{$start}tested outside {$owner['tests']}";
            }
        }

        return $findings;
    }

    /**
     * The attribute as a test writes it, such as #[Tests].
     */
    private static function attributeText(string $attribute): string
    {
        $name = class_basename($attribute);

        return "#[{$name}]";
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
     * A subject no test names, one named with the general attribute, one tested outside its domain and an untested
     * listener are found; a command and a state named with their own attributes in the domain's tests are not.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * The fixtures.
             */
            private const string FIXTURES = 'tests/Fixtures/TestedSubjects';

            /**
             * The subject namespace.
             */
            private const string SUBJECT_NAMESPACE = 'Tests\\Fixtures\\TestedSubjects\\src\\';

            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                $untestedCommand = self::FIXTURES."/src/Commands/LoneCommand.php\t"
                    .self::SUBJECT_NAMESPACE."Commands\\LoneCommand\tno test named with #[CommandTest]";

                $untestedListener = self::FIXTURES."/src/Listeners/LoneListener.php\t"
                    .self::SUBJECT_NAMESPACE."Listeners\\LoneListener\tno test named with #[ListenerTest]";

                $generalAttribute = self::FIXTURES."/src/Http/Pages/FixturePage.php\t"
                    .self::SUBJECT_NAMESPACE."Http\\Pages\\FixturePage\tnamed with #[Tests], not #[PageTest]";

                $outsideDomain = self::FIXTURES."/src/Commands/StrayCommand.php\t"
                    .self::SUBJECT_NAMESPACE."Commands\\StrayCommand\ttested outside ".self::FIXTURES.'/tests/';

                return [
                    new FixtureCase(
                        'each subject without a test of its type in its domain is found',
                        [
                            self::FIXTURES,
                        ],
                        [
                            $untestedCommand,
                            $outsideDomain,
                            $generalAttribute,
                            $untestedListener,
                        ],
                        [
                            $untestedCommand,
                            $outsideDomain,
                            $untestedListener,
                        ],
                    ),
                ];
            }
        };
    }
}
