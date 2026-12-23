<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Architecture\Support\NameWordSplitter;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a class of a domain that names the subject of another domain it does not require: in the name of the class or
 * of a method, property, parameter or variable. A domain that is only optional opens its words to the classes marked
 * with RequiresOptionalDomain for it, and to the domain's own class, which declares it and registers its parts. What a
 * domain requires counts with all that domain requires in turn.
 *
 * @phpstan-type NameFact array{name: string, place: string}
 * @phpstan-type ClassFact array{domain: string, class: string, isDomain: bool, required: list<string>,
 *     optional: list<string>, marks: list<string>, names: list<NameFact>}
 *
 * @extends CodeValidator<ClassFact>
 */
final readonly class SubjectWordValidator extends CodeValidator
{
    /**
     * The words each domain's subject is named with, by the name of the domain, each in its singular form.
     */
    private const array SUBJECT_WORDS = [
        'Agents' => ['agent'],
        'Autofill' => ['autofill'],
        'Automation' => ['automation'],
        'Chat' => ['chat'],
        'Comments' => ['comment'],
        'Delegation' => ['delegation'],
        'Documents' => ['document'],
        'Inboxes' => ['inbox'],
        'Instructions' => ['instruction'],
        'Integrations' => ['integration'],
        'Memory' => ['memory'],
        'Notifications' => ['notification'],
        'Plans' => ['plan', 'phase'],
        'Plugins' => ['plugin'],
        'Profiles' => ['profile'],
        'Projects' => ['project'],
        'Questions' => ['question'],
        'Reminders' => ['reminder'],
        'Rules' => ['rule'],
        'Scripts' => ['script'],
        'Secrets' => ['secret'],
        'Skills' => ['skill'],
        'Tasks' => ['task'],
        'Terminals' => ['terminal'],
        'Toolkits' => ['toolkit'],
    ];

    /**
     * The method names a vendor gives, which say nothing of a domain: a form request's and a Data's rules(), and the
     * getRules() of a validation attribute.
     */
    private const array VENDOR_METHODS = ['rules', 'getRules'];

    /**
     * The namespace of the domain a class is in.
     */
    private const string DOMAIN = '/^(.*?\bDomain\\\\(?:Core\\\\)?([A-Z][A-Za-z]*))(?:\\\\|$)/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'subject-word:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/DomainDependencyReader.php'),
            base_path('tests/Architecture/Support/NameWordSplitter.php'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [...self::domainFolders('src'), ...self::pathsMatching('domain/Core/*/src')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            $fullName = $class->namespacedName?->toString() ?? '';
            $domain = self::domainNameOf($fullName);

            if ($domain === '' || $class->name === null) {
                continue;
            }

            $isDomain = DomainDependencyReader::isDomain($class);

            $facts[] = [
                'domain' => $domain,
                'class' => $class->name->toString(),
                'isDomain' => $isDomain,
                'required' => $isDomain ? self::domainNamesOf(DomainDependencyReader::requiredOf($class)) : [],
                'optional' => $isDomain ? self::domainNamesOf(DomainDependencyReader::optionalOf($class)) : [],
                'marks' => array_map(self::domainNameOf(...), DomainDependencyReader::marksOf($class)),
                'names' => self::namesOf($class),
            ];
        }

        return $facts;
    }

    /**
     * @param  array<string, list<ClassFact>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $classes = array_merge([], ...array_values($facts));
        $required = [];
        $optional = [];

        foreach (array_filter($classes, static fn (array $class): bool => $class['isDomain']) as $domainClass) {
            $required[$domainClass['domain']] = $domainClass['required'];
            $optional[$domainClass['domain']] = $domainClass['optional'];
        }

        $findings = [];

        foreach ($classes as $class) {
            $allowed = self::allowedFor($class, $required);

            $optionalOfDomain = $optional[$class['domain']] ?? [];

            foreach (self::foreignNamesOf($class, $allowed) as $owner => $named) {
                $isOptional = in_array($owner, $optionalOfDomain, true);

                if ($isOptional && $class['isDomain']) {
                    continue;
                }

                $findings[] = $isOptional
                    ? self::unmarkedFindingFor($class, $owner, $named)
                    : self::unrequiredFindingFor($class, $owner, $named);
            }
        }

        $findings = array_values(array_unique($findings));

        sort($findings);

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A domain names only its own subject and those of the domains it requires: move the code, not the name.';
    }

    /**
     * Every name the class declares, with the place it stands: the class itself, its methods, its properties and the
     * parameters and variables of each method.
     *
     * @param  ClassLike  $class
     * @return list<NameFact>
     */
    private static function namesOf(ClassLike $class): array
    {
        $className = $class->name?->toString() ?? '';
        $names = [[
            'name' => $className,
            'place' => $className,
        ]];

        foreach (NodeIndex::findInstanceOf($class->stmts, Property::class) as $property) {
            foreach ($property->props as $item) {
                $names[] = self::nameAt($item->name->toString(), "{$className}::\${$item->name->toString()}");
            }
        }

        foreach ($class->getMethods() as $method) {
            array_push($names, ...self::methodNamesOf($className, $method));
        }

        return $names;
    }

    /**
     * The name of the method, unless a vendor gives it, and those of its parameters and variables.
     *
     * @param  string  $className
     * @param  ClassMethod  $method
     * @return list<NameFact>
     */
    private static function methodNamesOf(string $className, ClassMethod $method): array
    {
        $methodName = $method->name->toString();
        $place = "{$className}::{$methodName}";
        $names = [];

        if (! in_array($methodName, self::VENDOR_METHODS, true)) {
            $names[] = self::nameAt($methodName, $place);
        }

        foreach (NodeIndex::findInstanceOf($method, Param::class) as $parameter) {
            $names[] = self::variableNameAt($parameter->var, $place);
        }

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Variable::class) as $variable) {
            $names[] = self::variableNameAt($variable, $place);
        }

        return array_values(array_filter($names, static fn (array $name): bool => $name['name'] !== ''));
    }

    /**
     * The name of a parameter or variable at its method; an empty name for one whose name is worked out, or $this.
     *
     * @param  Node  $variable
     * @param  string  $place
     * @return NameFact
     */
    private static function variableNameAt(Node $variable, string $place): array
    {
        $isNamed = $variable instanceof Variable && is_string($variable->name) && $variable->name !== 'this';
        $name = $isNamed ? $variable->name : '';

        return self::nameAt($name, "{$place} \${$name}");
    }

    /**
     * @param  string  $name
     * @param  string  $place
     * @return NameFact
     */
    private static function nameAt(string $name, string $place): array
    {
        return [
            'name' => $name,
            'place' => $place,
        ];
    }

    /**
     * The domains whose words the class may say: its own, those its domain requires, and those it is marked for, each
     * with every domain they require in turn.
     *
     * @param  ClassFact  $class
     * @param  array<string, list<string>>  $required
     * @return array<string, true>
     */
    private static function allowedFor(array $class, array $required): array
    {
        $allowed = [];
        $open = [$class['domain'], ...$class['marks']];

        while ($open !== []) {
            $domain = array_pop($open);

            if (! isset($allowed[$domain])) {
                $allowed[$domain] = true;

                array_push($open, ...$required[$domain] ?? []);
            }
        }

        return $allowed;
    }

    /**
     * The words and places of the names of other domains' subjects the class may not say, by the owning domain.
     *
     * @param  ClassFact  $class
     * @param  array<string, true>  $allowed
     * @return array<string, array{words: list<string>, places: list<string>}>
     */
    private static function foreignNamesOf(array $class, array $allowed): array
    {
        $owners = self::ownersByWordForm();
        $named = [];

        foreach ($class['names'] as $name) {
            foreach (NameWordSplitter::of($name['name']) as $word) {
                $owner = $owners[$word] ?? '';

                if ($owner !== '' && ! isset($allowed[$owner])) {
                    $named[$owner]['words'][self::SUBJECT_WORDS[$owner][0]] = true;
                    $named[$owner]['places'][$name['place']] = true;
                }
            }
        }

        return array_map(static fn (array $found): array => [
            'words' => array_keys($found['words']),
            'places' => array_keys($found['places']),
        ], $named);
    }

    /**
     * The domain each form of a subject word belongs to: the word itself and its plurals.
     *
     * @return array<string, string>
     */
    private static function ownersByWordForm(): array
    {
        $owners = [];

        foreach (self::SUBJECT_WORDS as $domain => $words) {
            foreach ($words as $word) {
                $owners[$word] = $domain;
                $owners["{$word}s"] = $domain;
                $owners["{$word}es"] = $domain;
                $owners[self::regexReplace('/y$/', 'ies', $word)] = $domain;
            }
        }

        return $owners;
    }

    /**
     * The fault of a class that names the subject of a domain its domain has only as optional, and is not marked for.
     *
     * @param  ClassFact  $class
     * @param  string  $owner
     * @param  array{words: list<string>, places: list<string>}  $named
     * @return string
     */
    private static function unmarkedFindingFor(array $class, string $owner, array $named): string
    {
        return self::namedPart($class, $named)." but has {$owner} only as optional, and {$class['class']} does not "
            ."carry #[RequiresOptionalDomain({$owner}Domain::class)]. Mark the class when it is an extra for {$owner}, "
            ."else this knowledge belongs in {$owner} or a domain that requires it: move the code, do not rename it.";
    }

    /**
     * The fault of a class that names the subject of a domain its domain does not require.
     *
     * @param  ClassFact  $class
     * @param  string  $owner
     * @param  array{words: list<string>, places: list<string>}  $named
     * @return string
     */
    private static function unrequiredFindingFor(array $class, string $owner, array $named): string
    {
        return self::namedPart($class, $named)." but does not require {$owner}. This knowledge belongs in {$owner} or "
            .'a domain that requires it: move the code, do not rename it.';
    }

    /**
     * The start of a fault: the domain, the words it names and the places it names them.
     *
     * @param  ClassFact  $class
     * @param  array{words: list<string>, places: list<string>}  $named
     * @return string
     */
    private static function namedPart(array $class, array $named): string
    {
        $words = implode("', '", $named['words']);
        $places = implode(', ', $named['places']);

        return "{$class['domain']} names '{$words}' ({$places})";
    }

    /**
     * The names of the domains the class constants name.
     *
     * @param  list<Node\Expr\ClassConstFetch>  $fetches
     * @return list<string>
     */
    private static function domainNamesOf(array $fetches): array
    {
        $classNames = array_map(DomainDependencyReader::classNamedBy(...), $fetches);

        return array_values(array_filter(array_map(self::domainNameOf(...), $classNames)));
    }

    /**
     * The name of the domain a class is in, such as Chat; empty for a class of no domain.
     */
    private static function domainNameOf(string $class): string
    {
        if (self::regexMatch(self::DOMAIN, $class, $matches) === 1) {
            return $matches[2];
        }

        return '';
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
                        'a domain that names the subject of a domain it does not require is found, with every place',
                        ['tests/Fixtures/SubjectWord/NotRequired.php'],
                        [
                            "Agents names 'chat' (UserChatReader, UserChatReader::chatOf, "
                                .'UserChatReader::readAll $chats) but does not require Chat. This knowledge belongs in '
                                .'Chat or a domain that requires it: move the code, do not rename it.',
                        ],
                    ),
                    new FixtureCase(
                        'a required domain opens its words, and so does every domain it requires in turn',
                        ['tests/Fixtures/SubjectWord/Required.php'],
                        [],
                    ),
                    new FixtureCase(
                        'an optional domain opens its words only to the classes marked for it',
                        ['tests/Fixtures/SubjectWord/Optional.php'],
                        [
                            'Plans names \'chat\' (PlanNotice::$chatId) but has Chat only as optional, and '
                                .'PlanNotice does not carry #[RequiresOptionalDomain(ChatDomain::class)]. Mark the class '
                                .'when it is an extra for Chat, else this knowledge belongs in Chat or a domain that '
                                .'requires it: move the code, do not rename it.',
                        ],
                    ),
                ];
            }
        };
    }
}
