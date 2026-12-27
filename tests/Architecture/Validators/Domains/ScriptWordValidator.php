<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Data\JournalDto;
use App\Engine\Domains\Attributes\Registers;
use App\Engine\Options\Option;
use App\Engine\Reflection\ReflectedProperty;
use Domain\Scripts\Attributes\EnumWord;
use Domain\Scripts\Attributes\Help;
use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Contracts\DispatchableCommand;
use Domain\Scripts\Contracts\ScriptBinding;
use Domain\Scripts\Contracts\ScriptCondition;
use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Contracts\ScriptPage;
use Domain\Scripts\Contracts\ScriptRecipient;
use Domain\Scripts\Contracts\ScriptScope;
use Domain\Scripts\Contracts\ScriptTrigger;
use Override;
use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every class that gives the script language a word is listed by exactly one domain, a keyword's words stand only in
 * its class, and every value a trigger gives a script has its Help and a type a script can read.
 *
 * @phpstan-type Fact array{type: string, class: string, value: string, where: string}
 *
 * @extends CodeValidator<Fact>
 */
final readonly class ScriptWordValidator extends CodeValidator
{
    /**
     * The contracts whose classes the script language reads from the domains.
     */
    private const array CONTRACTS = [
        ScriptKeyword::class,
        ScriptTrigger::class,
        ScriptCondition::class,
        ScriptScope::class,
        DispatchableCommand::class,
        ScriptPage::class,
        ScriptRecipient::class,
        ScriptBinding::class,
    ];

    /**
     * A text that could be a word of the language: capital letters, words split by one space.
     */
    private const string WORD_TEXT = '/^[A-Z]+( [A-Z]+)*$/';

    /**
     * The types of value a script reads as they are.
     */
    private const array READABLE_TYPES = ['string', 'int', 'float', 'bool', 'array', Option::class];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'script-words:5';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [base_path('app'), ...self::domainCode()];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $facts = [...$facts, ...self::factsOfClass($file, $class)];
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $byType = self::byType($all);

        return [
            ...self::namingFindings($byType['filled'], $byType['named']),
            ...self::wordFindings($byType['words'], $byType['text']),
            ...self::valueFindings($byType['helpless'], $byType['unreadable']),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'List each script class among the extensions in the Registers of one domain class, and read a word of the language from its keyword, as Keyword::of(IfKeyword::class)->words.';
    }

    // ----------[ Internals ]----------

    /**
     * What one class says: the contracts it fills, the classes it lists for other domains, its words as a keyword, and the
     * texts it writes that could be words.
     *
     * @param  ParsedFile  $file
     * @param  Class_  $class
     * @return list<Fact>
     */
    private static function factsOfClass(ParsedFile $file, Class_ $class): array
    {
        $name = $class->namespacedName?->toString() ?? '';
        $where = self::whereOf($file);
        $reflector = $file->reflectorOf($name);

        if ($reflector->isEmpty() || $class->isAbstract()) {
            return self::textsOf($class, $name, $where);
        }

        $facts = self::textsOf($class, $name, $where);

        if ($reflector->get()->hasAttribute(Registers::class)) {
            $facts = [...$facts, ...self::namedBy($class, $name)];
        }

        if ($reflector->get()->hasAttribute(EnumWord::class)) {
            $facts[] = self::fact('filled', $name, EnumWord::class, $name);
        }

        foreach ($reflector->get()->interfaces() as $interface) {
            $facts = [...$facts, ...self::factsOfInterface($file, $class, $name, $interface->name())];
        }

        return $facts;
    }

    /**
     * What a class says by one interface it implements.
     *
     * @param  ParsedFile  $file
     * @param  Class_  $class
     * @param  string  $name
     * @param  string  $interface
     * @return list<Fact>
     */
    private static function factsOfInterface(ParsedFile $file, Class_ $class, string $name, string $interface): array
    {
        if (! in_array($interface, self::CONTRACTS, true)) {
            return [];
        }

        $filled = self::fact('filled', $name, $interface, $name);

        return match ($interface) {
            ScriptKeyword::class => [$filled, ...self::wordsOf($class, $name)],
            ScriptTrigger::class => [$filled, ...self::valueFaultsOf($file, $class, $name)],
            default => [$filled],
        };
    }

    /**
     * Every class the domain class names, among them those it lists in its extensions.
     *
     * @param  Class_  $class
     * @param  string  $name
     * @return list<Fact>
     */
    private static function namedBy(Class_ $class, string $name): array
    {
        return array_map(
            self::fact('named', ?, $name, $name),
            array_values(array_unique(self::classesNamedIn($class))),
        );
    }

    /**
     * The classes the code names by their ::class names.
     *
     * @param  Node  $code
     * @return list<string>
     */
    private static function classesNamedIn(Node $code): array
    {
        $fetches = NodeIndex::findInstanceOf($code, ClassConstFetch::class);
        $classFetches = array_filter($fetches, self::isClassName(...));

        return array_values(array_map(self::classOf(...), $classFetches));
    }

    /**
     * Whether the fetch reads a class's name, such as IfKeyword::class.
     */
    private static function isClassName(ClassConstFetch $fetch): bool
    {
        return $fetch->name instanceof Identifier && $fetch->name->toString() === 'class' && $fetch->class instanceof Name;
    }

    /**
     * The class a ::class fetch names.
     */
    private static function classOf(ClassConstFetch $fetch): string
    {
        $class = $fetch->class;

        if ($class instanceof Name) {
            return $class->toString();
        }

        return '';
    }

    /**
     * The words a keyword's attribute gives it.
     *
     * @param  Class_  $class
     * @param  string  $name
     * @return list<Fact>
     */
    private static function wordsOf(Class_ $class, string $name): array
    {
        $words = self::argumentOf($class, Keyword::class, 0);

        if (! $words instanceof String_) {
            return [];
        }

        return [self::fact('words', $name, $words->value, $name)];
    }

    /**
     * The values of a trigger a script cannot read: a property without its Help, or of a type a script has no use for.
     *
     * @param  ParsedFile  $file
     * @param  Class_  $class
     * @param  string  $name
     * @return list<Fact>
     */
    private static function valueFaultsOf(ParsedFile $file, Class_ $class, string $name): array
    {
        $values = self::argumentOf($class, WordOf::class, 2);
        $faults = [];

        foreach ($values === null ? [] : self::classesNamedIn($values) as $named) {
            $properties = $file->reflectorOf($named)->map(
                static fn ($reflector): array => $reflector->properties(),
            )->getOrElse([]);

            foreach ($properties as $property) {
                $faults = [...$faults, ...self::faultsOfValue($file, $named, $property, $name)];
            }
        }

        return $faults;
    }

    /**
     * What the attribute of the class is given at the place; null when the class has no such attribute.
     */
    private static function argumentOf(Class_ $class, string $attribute, int $position): Expr|null
    {
        $written = array_find(
            NodeIndex::findInstanceOf($class->attrGroups, Attribute::class),
            static fn (Attribute $found): bool => $found->name->toString() === $attribute,
        );

        return $written?->args[$position]->value ?? null;
    }

    /**
     * What keeps a script from reading one value.
     *
     * @param  ParsedFile  $file
     * @param  string  $values
     * @param  ReflectedProperty  $property
     * @param  string  $trigger
     * @return list<Fact>
     */
    private static function faultsOfValue(
        ParsedFile $file,
        string $values,
        ReflectedProperty $property,
        string $trigger,
    ): array {
        $faults = [];
        $where = class_basename($values)."::\${$property->name()}";
        $type = $property->namedType()->getOrElse('mixed');

        if (! $property->isMarkedWith(Help::class)) {
            $faults[] = self::fact('helpless', $values, $where, $trigger);
        }

        if (! self::isReadableType($file, $type)) {
            $faults[] = self::fact('unreadable', $values, $where, $type);
        }

        return $faults;
    }

    /**
     * Whether a script can read a value of the type: a text, a number, yes or no, a list, an enum or a class of values.
     */
    private static function isReadableType(ParsedFile $file, string $type): bool
    {
        if (in_array($type, self::READABLE_TYPES, true)) {
            return true;
        }

        $reflector = $file->reflectorOf($type);

        return $reflector->isDefined()
            && ($reflector->get()->isEnum() || $reflector->get()->isSubclassOf(JournalDto::class));
    }

    /**
     * The texts the class writes that could be words of the language, each with its line.
     *
     * @param  Class_  $class
     * @param  string  $name
     * @param  string  $where
     * @return list<Fact>
     */
    private static function textsOf(Class_ $class, string $name, string $where): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($class, String_::class) as $text) {
            if (self::regexMatch(self::WORD_TEXT, $text->value) === 1) {
                $facts[] = self::fact('text', $name, $text->value, "{$where}:{$text->getStartLine()}");
            }
        }

        return $facts;
    }

    /**
     * One fact.
     *
     * @param  string  $type
     * @param  string  $class
     * @param  string  $value
     * @param  string  $where
     * @return Fact
     */
    private static function fact(string $type, string $class, string $value, string $where): array
    {
        return [
            'type' => $type,
            'class' => $class,
            'value' => $value,
            'where' => $where,
        ];
    }

    /**
     * The facts by their type.
     *
     * @param  list<Fact>  $facts
     * @return array{filled: list<Fact>, named: list<Fact>, words: list<Fact>, text: list<Fact>, helpless: list<Fact>, unreadable: list<Fact>}
     */
    private static function byType(array $facts): array
    {
        return [
            'filled' => self::ofType($facts, 'filled'),
            'named' => self::ofType($facts, 'named'),
            'words' => self::ofType($facts, 'words'),
            'text' => self::ofType($facts, 'text'),
            'helpless' => self::ofType($facts, 'helpless'),
            'unreadable' => self::ofType($facts, 'unreadable'),
        ];
    }

    /**
     * The facts of one type.
     *
     * @param  list<Fact>  $facts
     * @param  string  $type
     * @return list<Fact>
     */
    private static function ofType(array $facts, string $type): array
    {
        $ofType = array_filter($facts, static fn (array $fact): bool => $fact['type'] === $type);

        return array_values($ofType);
    }

    /**
     * A finding for each class of a contract that no provider names, or that two name.
     *
     * @param  list<Fact>  $filled
     * @param  list<Fact>  $named
     * @return list<string>
     */
    private static function namingFindings(array $filled, array $named): array
    {
        $findings = [];

        foreach ($filled as $fact) {
            $namers = self::namersOf($fact['class'], $named);
            $contract = class_basename($fact['value']);

            if ($namers === []) {
                $findings[] = "{$fact['class']} fills {$contract}, but no domain names it: list it among the extensions of its domain";
            }

            if (count($namers) > 1) {
                $both = implode(' and ', $namers);

                $findings[] = "{$fact['class']} is named by {$both}: name it in one domain class";
            }
        }

        return $findings;
    }

    /**
     * The classes whose provider names the class.
     *
     * @param  string  $class
     * @param  list<Fact>  $named
     * @return list<string>
     */
    private static function namersOf(string $class, array $named): array
    {
        $namers = [];

        foreach ($named as $fact) {
            if ($fact['class'] === $class) {
                $namers[] = $fact['value'];
            }
        }

        return array_values(array_unique($namers));
    }

    /**
     * A finding for each text that writes a keyword's words outside the keyword's class.
     *
     * @param  list<Fact>  $words
     * @param  list<Fact>  $texts
     * @return list<string>
     */
    private static function wordFindings(array $words, array $texts): array
    {
        $keywordOf = array_column($words, 'class', 'value');
        $findings = [];

        foreach ($texts as $text) {
            $keyword = $keywordOf[$text['value']] ?? $text['class'];

            if ($keyword !== $text['class']) {
                $short = class_basename($keyword);

                $findings[] = "{$text['where']} writes {$text['value']} outside {$short}: read it from Keyword::of({$short}::class)->words";
            }
        }

        return $findings;
    }

    /**
     * A finding for each value of a trigger without its Help or of a type a script cannot read, each once.
     *
     * @param  list<Fact>  $helpless
     * @param  list<Fact>  $unreadable
     * @return list<string>
     */
    private static function valueFindings(array $helpless, array $unreadable): array
    {
        $findings = [
            ...array_map(static fn (array $fact): string => "{$fact['value']} has no Help: say what it holds with #[Help]", $helpless),
            ...array_map(static fn (array $fact): string => "{$fact['value']} is a {$fact['where']}: give a script a text, a number, yes or no, a list, an enum or a class of values", $unreadable),
        ];

        return array_values(array_unique($findings));
    }

    /**
     * The file's path from the project root.
     */
    private static function whereOf(ParsedFile $file): string
    {
        return substr($file->path, strlen(base_path()) + 1);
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
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a keyword no domain names, one two domains name, a word written outside its keyword and values a script cannot read are found',
                        ['tests/Fixtures/ScriptWords'],
                        [
                            'Tests\\Fixtures\\ScriptWords\\LooseKeyword fills ScriptKeyword, but no domain names it: list it among the extensions of its domain',
                            'Tests\\Fixtures\\ScriptWords\\SharedKeyword is named by Tests\\Fixtures\\ScriptWords\\GardenDomain and Tests\\Fixtures\\ScriptWords\\OrchardDomain: name it in one domain class',
                            'tests/Fixtures/ScriptWords/WordParser.php:19 writes SHOUT outside ShoutKeyword: read it from Keyword::of(ShoutKeyword::class)->words',
                            'WeatherValues::$rain has no Help: say what it holds with #[Help]',
                            'WeatherValues::$at is a DateTimeImmutable: give a script a text, a number, yes or no, a list, an enum or a class of values',
                        ],
                    ),
                ];
            }
        };
    }
}
