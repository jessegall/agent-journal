<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Tests;

use Illuminate\Support\Str;
use Override;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\PropertyItem;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\NameWordSplitter;
use Tests\Support\NeededDomainReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The base AssertableJournal and what it uses know no domain: no class of one, and no name with a word of a domain or
 * of its models. A domain's own class extends the base one in a tests folder, and no other support class looks for raised
 * events. Each fault is "path:line<TAB>fault".
 *
 * @phpstan-type Fact array{type: 'word'|'name'|'class', domain: string, name: string, location: string}
 *
 * @extends CodeValidator<Fact>
 */
final readonly class AssertableJournalDomainValidator extends CodeValidator
{
    private const string BASE_FOLDER = 'tests/Support/Journal/';

    private const string BASE = 'AssertableJournal';

    private const string DOMAIN_FILE = '#(?:^|/)[Dd]omain/(?:Core/)?([A-Z][A-Za-z]*)/#';

    private const string MODEL_FILE = '#(?:^|/)[Dd]omain/(?:Core/)?([A-Z][A-Za-z]*)/(?:src/)?Models/([A-Za-z]+)\.php$#';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'assertable-journal-domain:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Support/NameWordSplitter.php')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        $tests = NeededDomainReader::isolatedTestFolders();

        return [...self::testFolders(), ...self::domainCode(), ...$tests];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = ltrim(substr($file->path, strlen(base_path())), '/');
        $facts = self::wordFactsOf($relative);
        $isBase = str_contains($relative, self::BASE_FOLDER);

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            if ($isBase) {
                array_push($facts, ...self::baseFactsOf($class, $relative));

                continue;
            }

            array_push($facts, ...self::testFactsOf($class, $relative));
        }

        return $facts;
    }

    /**
     * @param  array<string, list<Fact>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $words = array_filter($all, static fn (array $fact): bool => $fact['type'] === 'word');
        $faults = [];

        foreach ($all as $fact) {
            if ($fact['type'] === 'class') {
                $faults[] = "{$fact['location']}\t{$fact['name']}";
            }

            if ($fact['type'] === 'name') {
                array_push($faults, ...self::wordFaultsOf($fact, $words));
            }
        }

        $unique = array_values(array_unique($faults));

        sort($unique);

        return $unique;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'The base AssertableJournal holds only what is true for every domain. Put what is about one domain in the '
            .'AssertableJournal of that domain, in its tests folder, and ask raised events of that class.';
    }

    // ----------[ Internals ]----------

    /**
     * The words of the domain of the file, and of the model it declares.
     *
     * @param  string  $relative
     * @return list<Fact>
     */
    private static function wordFactsOf(string $relative): array
    {
        $facts = [];

        if (self::regexMatch(self::DOMAIN_FILE, $relative, $found) === 1) {
            $facts[] = self::fact('word', $found[1], $found[1], '');
        }

        if (self::regexMatch(self::MODEL_FILE, $relative, $model) === 1) {
            $facts[] = self::fact('word', $model[1], $model[2], '');
        }

        return $facts;
    }

    /**
     * The names the base declares, and the classes of a domain it names.
     *
     * @param  ClassLike  $class
     * @param  string  $relative
     * @return list<Fact>
     */
    private static function baseFactsOf(ClassLike $class, string $relative): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($class, Name::class) as $name) {
            $used = ltrim($name->toString(), '\\');

            if (str_starts_with($used, 'Domain\\')) {
                $fault = "the base names {$used}, which belongs to a domain";

                $facts[] = self::fact('class', '', $fault, "{$relative}:{$name->getStartLine()}");
            }
        }

        $declared = [
            ...NodeIndex::findInstanceOf($class, ClassMethod::class),
            ...NodeIndex::findInstanceOf($class, PropertyItem::class),
            ...NodeIndex::findInstanceOf($class, Variable::class),
        ];

        foreach ($declared as $node) {
            $name = $node->name;

            $text = $name instanceof Identifier ? $name->toString() : $name;

            if (is_string($text)) {
                $facts[] = self::fact('name', '', $text, "{$relative}:{$node->getStartLine()}");
            }
        }

        return $facts;
    }

    /**
     * What is wrong with a class of a test: a journal outside a tests folder of a domain, one that extends nothing, or a
     * support class of its own for raised events.
     *
     * @param  ClassLike  $class
     * @param  string  $relative
     * @return list<Fact>
     */
    private static function testFactsOf(ClassLike $class, string $relative): array
    {
        $name = $class->name?->toString() ?? '';
        $parent = $class instanceof Class_ ? $class->extends?->getLast() ?? '' : '';
        $location = "{$relative}:{$class->getStartLine()}";
        $isJournal = str_ends_with($name, self::BASE);
        $extendsJournal = str_ends_with($parent, self::BASE);
        $facts = [];

        if ($isJournal && ! $extendsJournal) {
            $facts[] = self::fact('class', '', "{$name} is no subclass of AssertableJournal", $location);
        }

        if ($extendsJournal && ! str_contains($relative, '/tests/')) {
            $facts[] = self::fact('class', '', "{$name} extends AssertableJournal outside a domain's tests", $location);
        }

        foreach ($extendsJournal ? [] : $class->getMethods() as $method) {
            $words = NameWordSplitter::of($method->name->toString());

            if (($words[0] ?? '') === 'assert' && in_array('raised', $words, true)) {
                $fault = "{$method->name->toString()} looks for raised events of its own: use journal->assertRaised";

                $facts[] = self::fact('class', '', $fault, "{$relative}:{$method->getStartLine()}");
            }
        }

        return $facts;
    }

    /**
     * The fault for each domain whose word the name holds.
     *
     * @param  Fact  $fact
     * @param  array<array-key, Fact>  $words
     * @return list<string>
     */
    private static function wordFaultsOf(array $fact, array $words): array
    {
        $held = self::singularWordsOf($fact['name']);
        $faults = [];

        foreach ($words as $word) {
            if (str_contains($held, self::singularWordsOf($word['name']))) {
                $faults[] = "{$fact['location']}\t{$fact['name']} holds a word of {$word['domain']}: "
                    .'it belongs in the AssertableJournal of that domain';
            }
        }

        return $faults;
    }

    /**
     * The words of a name in the singular, each between spaces.
     */
    private static function singularWordsOf(string $name): string
    {
        $words = array_map(Str::singular(...), NameWordSplitter::of($name));

        return ' '.implode(' ', $words).' ';
    }

    /**
     * @param  'word'|'name'|'class'  $type
     * @param  string  $domain
     * @param  string  $name
     * @param  string  $location
     * @return Fact
     */
    private static function fact(string $type, string $domain, string $name, string $location): array
    {
        return [
            'type' => $type,
            'domain' => $domain,
            'name' => $name,
            'location' => $location,
        ];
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
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                $folder = 'tests/Fixtures/AssertableJournalDomain';
                $base = "{$folder}/tests/Support/Journal/AssertableJournal.php";
                $belongs = 'it belongs in the AssertableJournal of that domain';

                return [
                    new FixtureCase(
                        'a method and a class of a domain in the base are found, as is a journal in no tests of a domain '
                            .'and a helper for raised events; the journal of a domain is not',
                        [$folder],
                        [
                            "{$folder}/Stray.php:9\tStrayAssertableJournal extends AssertableJournal outside a domain's tests",
                            "{$folder}/domain/Lamps/tests/Support/LampHelpers.php:14\tassertLampRaised looks for raised events of its own: use journal->assertRaised",
                            "{$base}:16\tthe base names Domain\\Lamps\\Models\\Lamp, which belongs to a domain",
                            "{$base}:21\tassertLampIsLit holds a word of Lamps: {$belongs}",
                        ],
                    ),
                ];
            }
        };
    }
}
