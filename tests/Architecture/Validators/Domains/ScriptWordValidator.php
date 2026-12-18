<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Scripting\Attributes\Help;
use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\Contracts\ScriptTrigger;
use Override;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every class of a script contract that has a Provider is named by exactly one domain, a keyword's words stand only in
 * its class, and every value a trigger gives a script has its Help and a type a script can read.
 *
 * @phpstan-type Fact array{type: string, class: string, value: string, where: string}
 *
 * @extends CodeValidator<Fact>
 */
final readonly class ScriptWordValidator extends CodeValidator
{
    /**
     * The namespace of the engine's scripting contracts.
     */
    private const string CONTRACTS = 'App\\Engine\\Scripting\\Contracts\\';

    /**
     * The interface a domain class implements to name the classes of a contract.
     */
    private const string PROVIDER_SUFFIX = 'Provider';

    /**
     * A text that could be a word of the language: capital letters, words split by one space.
     */
    private const string WORD_TEXT = '/^[A-Z]+( [A-Z]+)*$/';

    /**
     * The types of value a script reads as they are.
     */
    private const array READABLE_TYPES = [
        'string',
        'int',
        'float',
        'bool',
        'array',
        Option::class,
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'script-words:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('app'),
            ...self::domainCode(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $facts = [
                ...$facts,
                ...self::factsOfClass($file, $class),
            ];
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
        return 'Name each script class in the provider method of one domain class, and read a word of the language from its keyword, as IfKeyword::words().';
    }

    // ----------[ Internals ]----------

    /**
     * What one class says: the contracts it fills, the classes it names as a provider, its words as a keyword, and the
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

        foreach ($reflector->get()->interfaces() as $interface) {
            $facts = [
                ...$facts,
                ...self::factsOfInterface($file, $class, $name, $interface->name()),
            ];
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
        if (! str_starts_with($interface, self::CONTRACTS)) {
            return [];
        }

        if (str_ends_with($interface, self::PROVIDER_SUFFIX)) {
            return self::namedBy($file, $class, $name, $interface);
        }

        $hasProvider = $file->reflectorOf($interface.self::PROVIDER_SUFFIX)->isDefined();

        if (! $hasProvider) {
            return [];
        }

        $filled = self::fact('filled', $name, $interface, $name);

        return match ($interface) {
            ScriptKeyword::class => [
                $filled,
                ...self::wordsOf($class, $name),
            ],
            ScriptTrigger::class => [
                $filled,
                ...self::valueFaultsOf($file, $class, $name),
            ],
            default => [
                $filled,
            ],
        };
    }

    /**
     * The classes the provider methods of the class name.
     *
     * @param  ParsedFile  $file
     * @param  Class_  $class
     * @param  string  $name
     * @param  string  $provider
     * @return list<Fact>
     */
    private static function namedBy(ParsedFile $file, Class_ $class, string $name, string $provider): array
    {
        $facts = [];
        $methods = $file->reflectorOf($provider)->map(static fn ($reflector): array => $reflector->methods())->getOrElse([]);

        foreach ($methods as $method) {
            $declared = $class->getMethod($method->name());

            foreach (self::classesReturnedBy($declared) as $named) {
                $facts[] = self::fact('named', $named, $name, $name);
            }
        }

        return $facts;
    }

    /**
     * The classes a method returns by their ::class names; none for a method the class does not declare.
     *
     * @param  ClassMethod|null  $method
     * @return list<string>
     */
    private static function classesReturnedBy(ClassMethod|null $method = null): array
    {
        if ($method === null) {
            return [];
        }

        $fetches = NodeIndex::findInstanceOf($method, ClassConstFetch::class);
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
     * The words a keyword's words() method returns.
     *
     * @param  Class_  $class
     * @param  string  $name
     * @return list<Fact>
     */
    private static function wordsOf(Class_ $class, string $name): array
    {
        $method = $class->getMethod('words');
        $returns = $method === null ? [] : NodeIndex::findInstanceOf($method, Return_::class);
        $facts = [];

        foreach ($returns as $return) {
            if ($return->expr instanceof String_) {
                $facts[] = self::fact('words', $name, $return->expr->value, $name);
            }
        }

        return $facts;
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
        $faults = [];

        foreach (self::classesReturnedBy($class->getMethod('values')) as $values) {
            $properties = $file->reflectorOf($values)->map(static fn ($reflector): array => $reflector->properties())->getOrElse([]);

            foreach ($properties as $property) {
                $faults = [
                    ...$faults,
                    ...self::faultsOfValue($file, $values, $property, $name),
                ];
            }
        }

        return $faults;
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
    private static function faultsOfValue(ParsedFile $file, string $values, ReflectedProperty $property, string $trigger): array
    {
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

        return $reflector->isDefined() && ($reflector->get()->isEnum() || $reflector->get()->isSubclassOf(JournalDto::class));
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
            $isWord = self::regexMatch(self::WORD_TEXT, $text->value) === 1;

            if ($isWord) {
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
                $findings[] = "{$fact['class']} fills {$contract}, but no domain names it: name it in the provider method of its domain class";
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

                $findings[] = "{$text['where']} writes {$text['value']} outside {$short}: read it from {$short}::words()";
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
                        [
                            'tests/Fixtures/ScriptWords',
                        ],
                        [
                            'Tests\\Fixtures\\ScriptWords\\LooseKeyword fills ScriptKeyword, but no domain names it: name it in the provider method of its domain class',
                            'Tests\\Fixtures\\ScriptWords\\SharedKeyword is named by Tests\\Fixtures\\ScriptWords\\GardenDomain and Tests\\Fixtures\\ScriptWords\\OrchardDomain: name it in one domain class',
                            'tests/Fixtures/ScriptWords/WordParser.php:17 writes SHOUT outside ShoutKeyword: read it from ShoutKeyword::words()',
                            'WeatherValues::$rain has no Help: say what it holds with #[Help]',
                            'WeatherValues::$at is a DateTimeImmutable: give a script a text, a number, yes or no, a list, an enum or a class of values',
                        ],
                    ),
                ];
            }
        };
    }
}
