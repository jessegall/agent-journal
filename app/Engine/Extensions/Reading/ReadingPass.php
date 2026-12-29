<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Reading;

use App\Engine\Domains\NavigationSection;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Data\ExtensionMenuRowData;
use App\Engine\Extensions\Dto\ExtensionReading;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Arr;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Return_;

/**
 * One reading of the files of one extension, which notes what it cannot read along the way.
 */
final class ReadingPass
{
    private const string NAME_ATTRIBUTE = 'Laravel\\Mcp\\Server\\Attributes\\Name';

    private const string STATE_ATTRIBUTE = 'App\\Engine\\States\\Attributes\\State';

    private const string REGISTERS_ATTRIBUTE = 'App\\Engine\\Domains\\Attributes\\Registers';

    private const string NAVIGATION_EXTENSION = 'App\\Engine\\Domains\\Contracts\\NavigationExtension';

    private const string PAGE_VISIBILITY = 'App\\Engine\\Domains\\Contracts\\PageVisibility';

    private const string CARD_ATTRIBUTE = 'App\\Http\\Screens\\Attributes\\ChildCard';

    private const array EVERY_PAGE = [
        'FrameSection.vue',
        'ShellSection.vue',
        'ShellFooterSection.vue',
        'menuActions.ts',
    ];

    /**
     * @var list<string>
     */
    private array $unread = [];

    /**
     * The text of each word of lang/en, by the key code asks for it with.
     *
     * @var array<string, string>
     */
    private array $words = [];

    /**
     * @var array<string, SyntaxFile>
     */
    private array $trees = [];

    /**
     * @param  array<string, string>  $files
     */
    public function __construct(private readonly array $files)
    {
        foreach ($files as $path => $code) {
            if (str_ends_with($path, '.php')) {
                foreach (SyntaxFile::parse($code) as $tree) {
                    $this->trees[$path] = $tree;
                }
            }
        }

        $this->readWords();
    }

    /**
     * The facts, the classes of others it names, and what its composer.json requires.
     */
    public function reading(): ExtensionReading
    {
        $composer = $this->composer();

        $name = Arr::get($composer, 'name');

        $domain = self::nameOf($name)
            ->flatMap(fn (ExtensionName $found): Option => $this->classOf($found, $found->domainFile()));

        $facts = $this->factsOf($composer, ExtensionText::lineOf($name, ExtensionText::NAME_LIMIT), $domain);

        return new ExtensionReading(
            $facts,
            $this->usedClasses(),
            array_map(strval(...), array_keys((array) Arr::get($composer, 'require'))),
            $domain->isDefined(),
        );
    }

    /**
     * What composer.json holds; empty without one that can be read.
     *
     * @return array<string, mixed>
     */
    private function composer(): array
    {
        $composer = Option::fromValue($this->files['composer.json'] ?? null)
            ->map(json_decode(?, true))
            ->getOrElse([]);

        if (is_array($composer)) {
            return $composer;
        }

        return [];
    }

    /**
     * The names that follow from the package name, when it is one.
     *
     * @param  mixed  $package
     * @return Option<ExtensionName>
     */
    private static function nameOf(mixed $package): Option
    {
        return Option::fromValue($package)
            ->filter(is_string(...))
            ->flatMap(ExtensionName::of(?));
    }

    /**
     * The class of the file, when it is the one of the domain of the name.
     *
     * @param  ExtensionName  $name
     * @param  string  $file
     * @return Option<Class_>
     */
    private function classOf(ExtensionName $name, string $file): Option
    {
        return Option::fromValue($this->trees[$file] ?? null)
            ->flatMap(static fn (SyntaxFile $tree): Option => $tree->declaredClass())
            ->filter(static fn (Class_ $class): bool => $class->namespacedName?->toString() === $name->domainClass());
    }

    /**
     * @param  array<string, mixed>  $composer
     * @param  Option<string>  $package
     * @param  Option<Class_>  $domain
     * @return ExtensionFacts
     */
    private function factsOf(
        array $composer,
        Option $package = new None(),
        Option $domain = new None(),
    ): ExtensionFacts {
        $registered = $domain->map($this->registeredIn(...))->getOrElse([]);
        $dependencies = $domain->map($this->dependenciesOf(...))->getOrElse([[], []]);
        $navigation = $domain->map($this->navigationOf(...))->getOrElse([[], false]);
        $extensions = (array) Arr::get($registered, 'extensions');
        $arrangesMenu = array_any($extensions, $this->arrangesMenu(...));
        $migrations = $this->filesUnder('database/migrations/', '.php');
        $pages = array_values(array_filter(self::textsOf($registered, 'pages'), $this->isWholePage(...)));

        return new ExtensionFacts(
            package: $package,
            title: $domain->flatMap($this->titleOf(...)),
            description: ExtensionText::lineOf($composer['description'] ?? null, ExtensionText::DESCRIPTION_LIMIT),
            license: ExtensionText::lineOf($composer['license'] ?? null, ExtensionText::NAME_LIMIT),
            authors: $this->authorsOf($composer),
            madeFor: ExtensionText::lineOf($composer['extra']['journal']['commit'] ?? null, ExtensionText::NAME_LIMIT),
            requiredDomains: $dependencies[0],
            optionalDomains: $dependencies[1],
            disables: self::textsOf($registered, 'disables'),
            pages: $pages,
            tools: $this->namedBy((array) Arr::get($registered, 'tools'), self::NAME_ATTRIBUTE, 0, 'tools'),
            recordTypes: array_map(strval(...), array_keys((array) Arr::get($registered, 'models'))),
            states: $this->namedBy((array) Arr::get($registered, 'states'), self::STATE_ATTRIBUTE, 1, 'states'),
            commands: self::textsOf($registered, 'commands'),
            navigation: $navigation[0],
            changesMenu: $navigation[1] || $arrangesMenu,
            settings: $domain->map($this->settingsOf(...))->getOrElse([]),
            migrations: array_map(basename(?, '.php'), $migrations),
            tables: $this->tablesOf($migrations),
            agentTexts: $this->agentTexts(),
            everyPage: array_values(array_filter(
                array_keys($this->files),
                static fn (string $path): bool => in_array(basename($path), self::EVERY_PAGE, true),
            )),
            unread: array_values(array_unique($this->unread)),
            pageTitles: $this->pageTitlesOf($pages),
        );
    }

    /**
     * Whether the registered class is a page of its own, as a card of a page is not.
     */
    private function isWholePage(string $class): bool
    {
        return $this->declarationOf($class)
            ->filter(static fn (Class_ $declared): bool => self::attributesOf($declared, self::CARD_ATTRIBUTE) !== [])
            ->isEmpty();
    }

    /**
     * The title of each page that no other page shares.
     *
     * @param  list<string>  $pages
     * @return array<string, string>
     */
    private function pageTitlesOf(array $pages): array
    {
        $titles = [];

        foreach ($pages as $page) {
            foreach ($this->pageTitleOf($page) as $title) {
                $titles[$page] = $title;
            }
        }

        $times = array_count_values($titles);

        return array_filter($titles, static fn (string $title): bool => $times[$title] === 1);
    }

    /**
     * The written title of the page, from its class or the nearest one it extends among the files.
     *
     * @param  string  $page
     * @return Option<string>
     */
    private function pageTitleOf(string $page): Option
    {
        foreach ($this->declarationOf($page) as $declared) {
            if ($declared->getMethod('title') !== null) {
                return $this->titleOf($declared);
            }

            if ($declared->extends !== null) {
                return $this->pageTitleOf($declared->extends->toString());
            }
        }

        return new None();
    }

    /**
     * The texts of one list of #[Registers].
     *
     * @param  array<string, array<array-key, mixed>>  $registered
     * @param  string  $kind
     * @return list<string>
     */
    private static function textsOf(array $registered, string $kind): array
    {
        return array_values(array_filter((array) Arr::get($registered, $kind), is_string(...)));
    }

    /**
     * The names of the makers, each on one line.
     *
     * @param  array<string, mixed>  $composer
     * @return list<string>
     */
    private function authorsOf(array $composer): array
    {
        $names = [];

        foreach ((array) Arr::get($composer, 'authors') as $author) {
            $name = is_array($author) ? ($author['name'] ?? null) : null;

            foreach (ExtensionText::lineOf($name, ExtensionText::NAME_LIMIT) as $line) {
                $names[] = $line;
            }
        }

        return $names;
    }

    /**
     * Every list of #[Registers] that is written out.
     *
     * @param  Class_  $domain
     * @return array<string, array<array-key, mixed>>
     */
    private function registeredIn(Class_ $domain): array
    {
        $registered = [];

        foreach (self::attributesOf($domain, self::REGISTERS_ATTRIBUTE) as $attribute) {
            foreach ($attribute->args as $argument) {
                $kind = (string) $argument->name?->toString();
                $value = SyntaxFile::literal($argument->value);

                if ($value->isDefined() && is_array($value->get())) {
                    $registered[$kind] = $value->get();
                } else {
                    $this->unread[] = $kind;
                }
            }
        }

        return $registered;
    }

    /**
     * The required and optional domains dependencies() returns.
     *
     * @param  Class_  $domain
     * @return array{list<string>, list<string>}
     */
    private function dependenciesOf(Class_ $domain): array
    {
        $found = [[], []];

        foreach ($this->returnOf($domain, 'dependencies') as $expression) {
            if (! $expression instanceof Expr\New_) {
                $this->unread[] = 'dependencies';

                continue;
            }

            foreach ($expression->getArgs() as $index => $argument) {
                $which = $argument->name?->toString() === 'optional' || ($argument->name === null && $index === 1) ? 1 : 0;
                $value = SyntaxFile::literal($argument->value);

                if ($value->isDefined()) {
                    $found[$which] = array_values((array) $value->get());
                } else {
                    $this->unread[] = 'dependencies';
                }
            }
        }

        return $found;
    }

    /**
     * The rows navigation() writes out, and whether it also does something that cannot be read.
     *
     * @param  Class_  $domain
     * @return array{list<ExtensionMenuRowData>, bool}
     */
    private function navigationOf(Class_ $domain): array
    {
        $rows = [];
        $isWorkedOut = false;

        foreach ($this->returnOf($domain, 'navigation') as $expression) {
            $isPlain = $expression instanceof Expr\StaticCall && $expression->name instanceof Identifier
                && in_array($expression->name->toString(), ['of', 'none'], true);

            if (! $isPlain) {
                $isWorkedOut = true;

                continue;
            }

            foreach ($expression->getArgs() as $argument) {
                $row = $this->rowOf($argument->value);
                $isWorkedOut = $isWorkedOut || $row->isEmpty();

                foreach ($row as $found) {
                    $rows[] = $found;
                }
            }
        }

        return [$rows, $isWorkedOut];
    }

    /**
     * @param  Expr  $expression
     * @return Option<ExtensionMenuRowData>
     */
    private function rowOf(Expr $expression): Option
    {
        if (! $expression instanceof Expr\New_ || count($expression->getArgs()) < 2) {
            return new None();
        }

        [$route, $label] = $expression->getArgs();
        $path = SyntaxFile::literal($route->value);
        $section = self::sectionOf($expression);
        $position = self::positionOf($expression);

        return $this->textOf($label->value)->flatMap(
            static fn (string $text): Option => $path->map(
                static fn (mixed $name): ExtensionMenuRowData => new ExtensionMenuRowData(
                    (string) $name,
                    $text,
                    $section,
                    $position,
                ),
            ),
        );
    }

    /**
     * The part of the menu a row stands in; the main one when none is written.
     */
    private static function sectionOf(Expr\New_ $row): NavigationSection
    {
        $written = self::argumentOf($row, 'section', 4)->map(static fn (Expr $value): string => match (true) {
            $value instanceof Expr\ClassConstFetch && $value->name instanceof Identifier => $value->name->toString(),
            default => '',
        })->getOrElse('');

        return array_find(
            NavigationSection::cases(),
            static fn (NavigationSection $section): bool => $section->name === $written,
        ) ?? NavigationSection::Main;
    }

    /**
     * The place of a row within its part of the menu; the first when none is written.
     */
    private static function positionOf(Expr\New_ $row): int
    {
        $position = self::argumentOf($row, 'position', 5)
            ->flatMap(static fn (Expr $value): Option => SyntaxFile::literal($value))
            ->getOrElse(0);

        if (is_int($position)) {
            return $position;
        }

        return 0;
    }

    /**
     * The argument of the name, or else the one at the place; none when neither is written.
     *
     * @param  Expr\New_  $new
     * @param  string  $name
     * @param  int  $place
     * @return Option<Expr>
     */
    private static function argumentOf(Expr\New_ $new, string $name, int $place): Option
    {
        $arguments = $new->getArgs();
        $named = array_find($arguments, static fn (Arg $argument): bool => $argument->name?->toString() === $name);
        $placed = $arguments[$place] ?? null;
        $unnamed = $placed?->name === null ? $placed : null;
        $found = $named ?? $unnamed;

        return Option::fromValue($found?->value);
    }

    /**
     * The text the expression gives: written out, or a word of the extension.
     *
     * @param  Expr  $expression
     * @return Option<string>
     */
    private function textOf(Expr $expression): Option
    {
        if ($expression instanceof Expr\FuncCall && $expression->name instanceof Name) {
            if ($expression->name->toString() !== '__' || $expression->getArgs() === []) {
                return new None();
            }

            return SyntaxFile::literal($expression->getArgs()[0]->value)
                ->flatMap(fn (mixed $key): Option => Option::fromValue($this->words[$key] ?? null))
                ->flatMap(ExtensionText::lineOf(?, ExtensionText::NAME_LIMIT));
        }

        return SyntaxFile::literal($expression)
            ->flatMap(ExtensionText::lineOf(?, ExtensionText::NAME_LIMIT));
    }

    /**
     * @param  Class_  $domain
     * @return Option<string>
     */
    private function titleOf(Class_ $domain): Option
    {
        foreach ($this->returnOf($domain, 'title') as $expression) {
            return $this->textOf($expression);
        }

        return new None();
    }

    /**
     * The keys of the settings settings() writes out.
     *
     * @param  Class_  $domain
     * @return list<string>
     */
    private function settingsOf(Class_ $domain): array
    {
        $keys = [];

        foreach ($this->returnOf($domain, 'settings') as $expression) {
            if (! $expression instanceof Expr\Array_) {
                $this->unread[] = 'settings';

                continue;
            }

            foreach ($expression->items as $item) {
                $isDeclaration = $item->value instanceof Expr\New_ || $item->value instanceof Expr\StaticCall;
                $arguments = $isDeclaration ? $item->value->getArgs() : [];
                $key = isset($arguments[0]) ? SyntaxFile::literal($arguments[0]->value) : new None();

                if ($key->isEmpty()) {
                    $this->unread[] = 'settings';

                    continue;
                }

                $keys[] = (string) $key->get();
            }
        }

        return $keys;
    }

    /**
     * What each return of the method gives.
     *
     * @param  Class_  $class
     * @param  string  $method
     * @return list<Expr>
     */
    private function returnOf(Class_ $class, string $method): array
    {
        $found = [];

        foreach ((array) $class->getMethod($method)?->stmts as $statement) {
            if ($statement instanceof Return_ && $statement->expr !== null) {
                $found[] = $statement->expr;
            }
        }

        return $found;
    }

    /**
     * The argument of the attribute of each class, at the place; a class without it is noted.
     *
     * @param  array<array-key, mixed>  $classes
     * @param  string  $attribute
     * @param  int  $place
     * @param  string  $kind
     * @return list<string>
     */
    private function namedBy(array $classes, string $attribute, int $place, string $kind): array
    {
        $names = [];

        foreach ($classes as $class) {
            $name = $this->attributeValueOf((string) $class, $attribute, $place);

            if ($name->isEmpty()) {
                $this->unread[] = $kind;
            }

            foreach ($name as $found) {
                $names[] = (string) $found;
            }
        }

        return $names;
    }

    /**
     * @param  string  $class
     * @param  string  $attribute
     * @param  int  $place
     * @return Option<mixed>
     */
    private function attributeValueOf(string $class, string $attribute, int $place): Option
    {
        foreach ($this->declarationOf($class) as $declared) {
            foreach (self::attributesOf($declared, $attribute) as $found) {
                $argument = $found->args[$place] ?? null;

                if (! $argument instanceof Arg) {
                    return new None();
                }

                return SyntaxFile::literal($argument->value);
            }
        }

        return new None();
    }

    /**
     * The declaration of a class among the files.
     *
     * @param  string  $class
     * @return Option<Class_>
     */
    private function declarationOf(string $class): Option
    {
        foreach ($this->trees as $tree) {
            foreach ($tree->declaredClass() as $declared) {
                if ($declared->namespacedName?->toString() === $class) {
                    return new Some($declared);
                }
            }
        }

        return new None();
    }

    /**
     * Whether the class arranges the menu itself.
     */
    private function arrangesMenu(mixed $class): bool
    {
        return $this->declarationOf((string) $class)
            ->filter(static fn (Class_ $declared): bool => array_any(
                $declared->implements,
                static fn (Name $name): bool => in_array(
                    $name->toString(),
                    [self::NAVIGATION_EXTENSION, self::PAGE_VISIBILITY],
                    true,
                ),
            ))
            ->isDefined();
    }

    /**
     * @param  Class_  $class
     * @param  string  $name
     * @return list<Attribute>
     */
    private static function attributesOf(Class_ $class, string $name): array
    {
        $found = [];

        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() === $name) {
                    $found[] = $attribute;
                }
            }
        }

        return $found;
    }

    /**
     * The paths under the folder with the ending, in order.
     *
     * @param  string  $folder
     * @param  string  $ending
     * @return list<string>
     */
    private function filesUnder(string $folder, string $ending): array
    {
        $paths = array_filter(
            array_keys($this->files),
            static fn (string $path): bool => str_starts_with($path, $folder) && str_ends_with($path, $ending),
        );

        sort($paths);

        return $paths;
    }

    /**
     * The tables the migrations create; a name that is worked out is noted.
     *
     * @param  list<string>  $migrations
     * @return list<string>
     */
    private function tablesOf(array $migrations): array
    {
        $tables = [];

        foreach ($migrations as $path) {
            foreach (Option::fromValue($this->trees[$path] ?? null) as $tree) {
                foreach ($tree->nodes(Expr\StaticCall::class) as $call) {
                    if (! self::createsTable($call)) {
                        continue;
                    }

                    $name = SyntaxFile::literal($call->getArgs()[0]->value);

                    if ($name->isEmpty()) {
                        $this->unread[] = 'tables';
                    }

                    foreach ($name as $table) {
                        $tables[] = (string) $table;
                    }
                }
            }
        }

        return array_values(array_unique($tables));
    }

    /**
     * Whether the call creates a table through the schema.
     */
    private static function createsTable(Expr\StaticCall $call): bool
    {
        return $call->class instanceof Name && $call->name instanceof Identifier
            && str_ends_with($call->class->toString(), 'Schema') && $call->name->toString() === 'create'
            && $call->getArgs() !== [];
    }

    /**
     * The texts every agent is told: each instruction, and each skill that is required.
     *
     * @return list<string>
     */
    private function agentTexts(): array
    {
        $skills = array_filter(
            $this->filesUnder('resources/skills/', 'SKILL.md'),
            fn (string $path): bool => preg_match('~^required:\s*true\s*$~m', $this->files[$path]) === 1,
        );

        return [...$this->filesUnder('resources/instructions/', '.md'), ...array_values($skills)];
    }

    /**
     * Reads the words of lang/en, each file a list written out.
     */
    private function readWords(): void
    {
        foreach ($this->trees as $path => $tree) {
            if (! str_starts_with($path, 'lang/en/')) {
                continue;
            }

            foreach ($tree->statements as $statement) {
                if (! $statement instanceof Return_ || $statement->expr === null) {
                    continue;
                }

                foreach (SyntaxFile::literal($statement->expr) as $words) {
                    foreach ((array) $words as $key => $word) {
                        if (is_string($word)) {
                            $this->words[basename($path, '.php').".{$key}"] = $word;
                        }
                    }
                }
            }
        }
    }

    /**
     * Every class of App\ or Domain\ the PHP files name.
     *
     * @return list<string>
     */
    private function usedClasses(): array
    {
        $classes = [];

        foreach ($this->trees as $tree) {
            $functions = [];

            foreach ($tree->nodes(Expr\FuncCall::class) as $call) {
                $functions[] = $call->name;
            }

            foreach ($tree->nodes(FullyQualified::class) as $name) {
                $text = $name->toString();

                if ((str_starts_with($text, 'App\\') || str_starts_with($text, 'Domain\\')) && ! in_array($name, $functions, true)) {
                    $classes[$text] = true;
                }
            }
        }

        return array_keys($classes);
    }
}
