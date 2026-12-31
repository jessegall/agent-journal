<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Reading;

use App\Engine\Attributes\RawData;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\EventGroup;
use App\Engine\Domains\NavigationSection;
use App\Engine\Extensions\Data\ExtensionDomainData;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Data\ExtensionMenuRowData;
use App\Engine\Extensions\Dto\ExtensionReading;
use App\Engine\Extensions\Dto\ExtensionRefusal;
use App\Engine\Extensions\Enums\BusExtension;
use App\Engine\Extensions\Enums\ExtensionRefusalType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Interface_;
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

    private const string NAVIGATION_ROW_ADDITION = 'App\\Engine\\Domains\\Contracts\\NavigationRowAddition';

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
    public function __construct(
        #[RawData('the files of an extension by path, as read from it')]
        private readonly array $files,
    ) {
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

        $namespaces = array_map(strval(...), array_keys((array) Arr::get($composer, 'autoload.psr-4')));

        $package = self::nameOf($name)->map(
            static fn (ExtensionName $found): ExtensionName => $found->declaring($namespaces),
        );

        $extension = $package->flatMap(fn (ExtensionName $found): Option => $this->classOf(
            $found->extensionClass(),
            $found->extensionFile(),
        ));

        $domains = $package->map(fn (ExtensionName $found): array => $this->domainsOf($found, $extension))
            ->getOrElse([]);

        $title = ExtensionText::lineOf($name, ExtensionText::NAME_LIMIT);
        $facts = $this->factsOf($composer, $domains, $title, $extension);

        $refusals = $package->map($this->layoutRefusals(?, $domains, $extension))
            ->getOrElse([]);

        $refusals = [...$refusals, ...$this->signalRefusals()];

        return new ExtensionReading(
            $facts,
            $this->usedClasses(),
            array_map(strval(...), array_keys((array) Arr::get($composer, 'require'))),
            $refusals,
        );
    }

    /**
     * The event classes named where a page must listen for an event group.
     *
     * @return list<ExtensionRefusal>
     */
    private function signalRefusals(): array
    {
        $declarations = [];

        foreach ($this->trees as $tree) {
            foreach ([...$tree->nodes(Class_::class), ...$tree->nodes(Interface_::class)] as $declaration) {
                if ($declaration->namespacedName !== null) {
                    $declarations[$declaration->namespacedName->toString()] = $declaration;
                }
            }
        }

        $refusals = [];

        foreach ($this->trees as $tree) {
            foreach ($tree->nodes(Attribute::class) as $attribute) {
                $name = $attribute->name->toString();
                $arguments = [];

                foreach ($attribute->args as $argument) {
                    if ($name === 'App\\Engine\\Records\\Attributes\\ReloadSignal'
                        || ($name === 'App\\Http\\Attributes\\DataResolver'
                            && $argument->name?->toString() === 'reloadSignals')) {
                        foreach (SyntaxFile::literal($argument->value) as $value) {
                            $arguments = [...$arguments, ...(is_array($value) ? $value : [$value])];
                        }
                    }
                }

                foreach ($arguments as $group) {
                    if (! is_string($group)) {
                        continue;
                    }

                    $declaration = $declarations[$group] ?? null;

                    if ($declaration === null) {
                        continue;
                    }

                    $isInterface = $declaration instanceof Interface_;
                    $extends = $this->extendsBusMessage($group, $declarations, []);

                    $isKnown = $extends->isNot(BusExtension::Unknown);

                    if ($isKnown && ! EventGroup::isSent($isInterface, $extends->is(BusExtension::Extends))) {
                        $refusals[] = self::refusal(ExtensionRefusalType::UnsentGroup, $group);
                    }
                }
            }
        }

        return $refusals;
    }

    /**
     * Whether a declared interface extends BusMessage, if its parents are known.
     *
     * @param  string  $name
     * @param  array<string, Class_|Interface_>  $declarations
     * @param  list<string>  $seen
     * @return BusExtension
     */
    private function extendsBusMessage(string $name, array $declarations, array $seen): BusExtension
    {
        if ($name === BusMessage::class) {
            return BusExtension::Extends;
        }

        if (in_array($name, $seen, true)) {
            return BusExtension::DoesNot;
        }

        $declaration = $declarations[$name] ?? null;

        if ($declaration === null) {
            return BusExtension::Unknown;
        }

        if (! $declaration instanceof Interface_) {
            return BusExtension::DoesNot;
        }

        $unknown = false;

        foreach ($declaration->extends as $parent) {
            $result = $this->extendsBusMessage($parent->toString(), $declarations, [...$seen, $name]);

            if ($result->is(BusExtension::Unknown)) {
                $unknown = true;
            } elseif ($result->is(BusExtension::Extends)) {
                return BusExtension::Extends;
            }
        }

        return $this->answerOf($unknown);
    }

    /**
     * The domains whose classes the files declare: those its extension class lists, or else its only one.
     *
     * @param  ExtensionName  $name
     * @param  Option<Class_>  $extension
     * @return list<ReadDomain>
     */
    private function domainsOf(ExtensionName $name, Option $extension = new None()): array
    {
        if ($extension->isEmpty()) {
            return $this->classOf($name->domainClass(), $name->domainFile())
                ->map(static fn (Class_ $class): array => [self::loneDomainOf($name, $class)])
                ->getOrElse([]);
        }

        $domains = [];

        foreach ($this->listedIn($extension->get()) as $listed) {
            foreach (self::folderNameOf($name, $listed) as $folder) {
                $file = "domain/{$folder}/src/{$folder}Domain.php";

                foreach ($this->classOf($listed, $file) as $class) {
                    $domains[] = new ReadDomain($listed, $class, "domain/{$folder}/");
                }
            }
        }

        return $domains;
    }

    /**
     * The one domain of a package without an extension class, at its root.
     */
    private static function loneDomainOf(ExtensionName $name, Class_ $class): ReadDomain
    {
        return new ReadDomain($name->domainClass(), $class, ReadDomain::PACKAGE_ROOT);
    }

    /**
     * The classes domains() of the extension class writes out; none for a list that is worked out.
     *
     * @param  Class_  $extension
     * @return list<string>
     */
    private function listedIn(Class_ $extension): array
    {
        foreach ($this->returnOf($extension, 'domains') as $expression) {
            $listed = SyntaxFile::literal($expression)->getOrElse([]);

            if (! is_array($listed)) {
                return [];
            }

            return array_values(array_filter($listed, is_string(...)));
        }

        return [];
    }

    /**
     * The folder of domain/ the class belongs in; none for a class that is not <Name>\<Folder>\<Folder>Domain.
     *
     * @param  ExtensionName  $name
     * @param  string  $class
     * @return Option<string>
     */
    private static function folderNameOf(ExtensionName $name, string $class): Option
    {
        $steps = explode('\\', Str::after($class, $name->bundleNamespace()));

        $isDomainClass = str_starts_with($class, $name->bundleNamespace())
            && count($steps) === 2 && $steps[1] === "{$steps[0]}Domain";

        return Option::when($isDomainClass, $steps[0]);
    }

    /**
     * What is wrong with how the domains are laid out: a listed domain without its class, a folder that is not listed
     * and domains that need each other.
     *
     * @param  ExtensionName  $name
     * @param  list<ReadDomain>  $domains
     * @param  Option<Class_>  $extension
     * @return list<ExtensionRefusal>
     */
    private function layoutRefusals(ExtensionName $name, array $domains, Option $extension = new None()): array
    {
        $refusals = [];
        $found = array_map(static fn (ReadDomain $domain): string => $domain->class, $domains);

        if ($extension->isEmpty()) {
            if ($found !== []) {
                return [];
            }

            return [self::refusal(ExtensionRefusalType::NoDomain, $name->domainFile())];
        }

        $listed = $this->listedIn($extension->get());

        if ($listed === []) {
            $refusals[] = self::refusal(ExtensionRefusalType::NoDomain, $name->extensionFile());
        }

        foreach (array_diff($listed, $found) as $class) {
            $refusals[] = self::refusal(ExtensionRefusalType::NoDomain, $class);
        }

        foreach (array_diff($this->domainFolders(), $this->folderNamesOf($domains)) as $folder) {
            $refusals[] = self::refusal(ExtensionRefusalType::UnlistedDomain, "domain/{$folder}");
        }

        foreach ($this->circleOf($domains) as $circle) {
            $refusals[] = self::refusal(ExtensionRefusalType::CircularDomains, $circle);
        }

        return $refusals;
    }

    /**
     * The names of the folders under domain/.
     *
     * @return list<string>
     */
    private function domainFolders(): array
    {
        $folders = [];

        foreach (array_keys($this->files) as $path) {
            if (str_starts_with($path, 'domain/') && substr_count($path, '/') > 1) {
                $folders[explode('/', $path)[1]] = true;
            }
        }

        return array_keys($folders);
    }

    /**
     * @param  list<ReadDomain>  $domains
     * @return list<string>
     */
    private function folderNamesOf(array $domains): array
    {
        return array_map(static fn (ReadDomain $domain): string => basename($domain->folder), $domains);
    }

    /**
     * The names of the first domains found that need each other, directly or through others.
     *
     * @param  list<ReadDomain>  $domains
     * @return Option<string>
     */
    private function circleOf(array $domains): Option
    {
        $required = [];

        foreach ($domains as $domain) {
            $required[$domain->class] = $this->dependenciesOf($domain->declaration)[0];
        }

        foreach (array_keys($required) as $class) {
            $circle = self::pathBackTo($class, $class, $required, []);

            if ($circle !== []) {
                $names = array_map(class_basename(...), $circle);

                return new Some(implode(', ', $names));
            }
        }

        return new None();
    }

    /**
     * The classes on the way from the domain back to the start; empty when there is no way back.
     *
     * @param  string  $class
     * @param  string  $start
     * @param  array<string, list<string>>  $required  the requirements of each domain of the extension
     * @param  list<string>  $seen
     * @return list<string>
     */
    private static function pathBackTo(string $class, string $start, array $required, array $seen): array
    {
        $needed = $required[$class] ?? [];

        foreach ($needed as $next) {
            if ($next === $start) {
                return [...$seen, $class];
            }

            if (in_array($next, [...$seen, $class], true)) {
                continue;
            }

            $path = self::pathBackTo($next, $start, $required, [...$seen, $class]);

            if ($path !== []) {
                return $path;
            }
        }

        return [];
    }

    /**
     * @param  ExtensionRefusalType  $type
     * @param  string  $about
     * @return ExtensionRefusal
     */
    private static function refusal(ExtensionRefusalType $type, string $about): ExtensionRefusal
    {
        return new ExtensionRefusal($type, new Some($about));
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
     * The class of the file, when it is the one of the name.
     *
     * @param  string  $name
     * @param  string  $file
     * @return Option<Class_>
     */
    private function classOf(string $name, string $file): Option
    {
        return Option::fromValue($this->trees[$file] ?? null)
            ->flatMap(static fn (SyntaxFile $tree): Option => $tree->declaredClass())
            ->filter(static fn (Class_ $class): bool => $class->namespacedName?->toString() === $name);
    }

    /**
     * The facts of all its domains together, in their order.
     *
     * @param  array<string, mixed>  $composer
     * @param  list<ReadDomain>  $domains
     * @param  Option<string>  $package
     * @param  Option<Class_>  $extension
     * @return ExtensionFacts
     */
    private function factsOf(
        array $composer,
        array $domains,
        Option $package = new None(),
        Option $extension = new None(),
    ): ExtensionFacts {
        $registered = [];
        $required = [];
        $optional = [];
        $rows = [];
        $settings = [];
        $isWorkedOut = false;

        foreach ($domains as $domain) {
            foreach ($this->registeredIn($domain->declaration) as $type => $values) {
                $registered[$type] = [...$registered[$type] ?? [], ...$values];
            }

            [$needed, $extra] = $this->dependenciesOf($domain->declaration);
            [$written, $isPartlyWorkedOut] = $this->navigationOf($domain->declaration);
            $required = [...$required, ...$needed];
            $optional = [...$optional, ...$extra];
            $rows = [...$rows, ...$written];
            $isWorkedOut = $isWorkedOut || $isPartlyWorkedOut;
            $settings = [...$settings, ...$this->settingsOf($domain->declaration)];
        }

        $own = array_map(static fn (ReadDomain $domain): string => $domain->class, $domains);

        $title = $extension->orElse(Option::fromValue($domains[0] ?? null)->map(
            static fn (ReadDomain $domain): Class_ => $domain->declaration,
        ));

        $folders = $this->foldersOf($domains);

        $extensions = (array) Arr::get($registered, 'extensions');
        $arrangesMenu = array_any($extensions, $this->arrangesMenu(...));

        $migrations = $this->filesUnderAll($folders, 'database/migrations/', '.php');

        usort($migrations, static fn (string $first, string $second): int => basename($first) <=> basename($second));

        $pages = array_values(array_filter(self::textsOf($registered, 'pages'), $this->isWholePage(...)));

        return new ExtensionFacts(
            package: $package,
            title: $title->flatMap($this->titleOf(...)),
            description: ExtensionText::lineOf($composer['description'] ?? null, ExtensionText::DESCRIPTION_LIMIT),
            license: ExtensionText::lineOf($composer['license'] ?? null, ExtensionText::NAME_LIMIT),
            authors: $this->authorsOf($composer),
            madeFor: ExtensionText::lineOf($composer['extra']['journal']['commit'] ?? null, ExtensionText::NAME_LIMIT),
            requiredDomains: array_values(array_unique(array_diff($required, $own))),
            optionalDomains: array_values(array_unique(array_diff($optional, $own))),
            disables: self::textsOf($registered, 'disables'),
            pages: $pages,
            tools: $this->namedBy((array) Arr::get($registered, 'tools'), self::NAME_ATTRIBUTE, 0, 'tools'),
            recordTypes: array_map(strval(...), array_keys((array) Arr::get($registered, 'models'))),
            states: $this->namedBy((array) Arr::get($registered, 'states'), self::STATE_ATTRIBUTE, 1, 'states'),
            commands: self::textsOf($registered, 'commands'),
            navigation: $rows,
            changesMenu: $isWorkedOut || $arrangesMenu,
            settings: $settings,
            migrations: array_map(basename(?, '.php'), $migrations),
            tables: $this->tablesOf($migrations),
            agentTexts: $this->agentTexts($folders),
            everyPage: array_values(array_filter(
                array_keys($this->files),
                static fn (string $path): bool => in_array(basename($path), self::EVERY_PAGE, true),
            )),
            unread: array_values(array_unique($this->unread)),
            pageTitles: $this->pageTitlesOf($pages),
            domains: $own,
            domainTexts: $this->domainTextsOf($domains),
            screenshots: new ScreenshotSorter()->sort($this->files, $this->words)->shown,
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
     * @param  string  $type
     * @return list<string>
     */
    private static function textsOf(array $registered, string $type): array
    {
        return array_values(array_filter((array) Arr::get($registered, $type), is_string(...)));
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
                $type = (string) $argument->name?->toString();
                $value = SyntaxFile::literal($argument->value);

                if ($value->isDefined() && is_array($value->get())) {
                    $registered[$type] = $value->get();
                } else {
                    $this->unread[] = $type;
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
                $which = $argument->name?->toString() === 'optional'
                    || ($argument->name === null && $index === 1)
                    ? 1
                    : 0;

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

        return $this->textOf($label->value)->flatMap(self::menuRowOf(?, $section, $position, $path));
    }

    /**
     * The part of the menu a row stands in; the main one when none is written.
     */
    private static function sectionOf(Expr\New_ $row): NavigationSection
    {
        $written = self::argumentOf($row, 'section', 4)->flatMap(self::constantNameOf(...));

        return array_find(
            NavigationSection::cases(),
            static fn (NavigationSection $section): bool => $written->select($section->name)->isDefined(),
        ) ?? NavigationSection::Main;
    }

    /**
     * The name of the class constant the value reads; none for a value that reads none.
     *
     * @param  Expr  $value
     * @return Option<string>
     */
    private static function constantNameOf(Expr $value): Option
    {
        if ($value instanceof Expr\ClassConstFetch && $value->name instanceof Identifier) {
            return new Some($value->name->toString());
        }

        return new None();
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
     * @param  int  $limit
     * @return Option<string>
     */
    private function textOf(Expr $expression, int $limit = ExtensionText::NAME_LIMIT): Option
    {
        if ($expression instanceof Expr\FuncCall && $expression->name instanceof Name) {
            if ($expression->name->toString() !== '__' || $expression->getArgs() === []) {
                return new None();
            }

            return SyntaxFile::literal($expression->getArgs()[0]->value)
                ->flatMap(fn (mixed $key): Option => Option::fromValue($this->words[$key] ?? null))
                ->flatMap(ExtensionText::lineOf(?, $limit));
        }

        return SyntaxFile::literal($expression)
            ->flatMap(ExtensionText::lineOf(?, $limit));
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
     * The title and description each domain gives itself; a domain without a title that can be read is left out.
     *
     * @param  list<ReadDomain>  $domains
     * @return list<ExtensionDomainData>
     */
    private function domainTextsOf(array $domains): array
    {
        $texts = [];

        foreach ($domains as $domain) {
            foreach ($this->titleOf($domain->declaration) as $title) {
                $texts[] = new ExtensionDomainData($title, $this->descriptionOf($domain->declaration));
            }
        }

        return $texts;
    }

    /**
     * The written description of the domain.
     *
     * @param  Class_  $domain
     * @return Option<string>
     */
    private function descriptionOf(Class_ $domain): Option
    {
        foreach ($this->returnOf($domain, 'description') as $expression) {
            return $this->textOf($expression, ExtensionText::DESCRIPTION_LIMIT);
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

                $key = Option::given($arguments[0] ?? null)
                    ->flatMap(static fn (Arg $argument): Option => SyntaxFile::literal($argument->value));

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
     * @param  string  $type
     * @return list<string>
     */
    private function namedBy(array $classes, string $attribute, int $place, string $type): array
    {
        $names = [];

        foreach ($classes as $class) {
            $name = $this->attributeValueOf((string) $class, $attribute, $place);

            if ($name->isEmpty()) {
                $this->unread[] = $type;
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
            ->filter(self::implementsMenuContract(...))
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
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function agentTexts(array $folders): array
    {
        $skills = array_filter(
            $this->filesUnderAll($folders, 'resources/skills/', 'SKILL.md'),
            fn (string $path): bool => preg_match('~^required:\s*true\s*$~m', $this->files[$path]) === 1,
        );

        return [...$this->filesUnderAll($folders, 'resources/instructions/', '.md'), ...array_values($skills)];
    }

    /**
     * The paths under the folder of each domain, each list in order.
     *
     * @param  list<string>  $folders
     * @param  string  $folder
     * @param  string  $ending
     * @return list<string>
     */
    private function filesUnderAll(array $folders, string $folder, string $ending): array
    {
        $paths = [];

        foreach ($folders as $root) {
            $paths = [...$paths, ...$this->filesUnder($root.$folder, $ending)];
        }

        return $paths;
    }

    /**
     * Reads the words of lang/en of the package and of each domain, each file a list written out.
     */
    private function readWords(): void
    {
        foreach ($this->trees as $path => $tree) {
            if (preg_match('~^(domain/[^/]+/)?lang/en/~', $path) !== 1) {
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

                $isNamed = str_starts_with($text, 'App\\') || str_starts_with($text, 'Domain\\');

                if ($isNamed && ! in_array($name, $functions, true)) {
                    $classes[$text] = true;
                }
            }
        }

        return array_keys($classes);
    }

    /**
     * The answer for an interface whose parents do not extend it: unknown when one of them could not be read.
     *
     * @param  bool  $unknown
     * @return BusExtension
     */
    private function answerOf(bool $unknown): BusExtension
    {
        if ($unknown) {
            return BusExtension::Unknown;
        }

        return BusExtension::DoesNot;
    }

    /**
     * The folders that are read, the package root when it has no domains.
     *
     * @param  list<ReadDomain>  $domains
     * @return list<string>
     */
    private function foldersOf(array $domains): array
    {
        if ($domains === []) {
            return [ReadDomain::PACKAGE_ROOT];
        }

        return array_map(static fn (ReadDomain $domain): string => $domain->folder, $domains);
    }

    /**
     * Whether the declared class implements a contract that arranges the menu.
     */
    private static function implementsMenuContract(Class_ $declared): bool
    {
        return array_any($declared->implements, self::isMenuContract(...));
    }

    /**
     * Whether the name is that of a contract that arranges the menu.
     */
    private static function isMenuContract(Name $name): bool
    {
        $contracts = [self::NAVIGATION_EXTENSION, self::NAVIGATION_ROW_ADDITION, self::PAGE_VISIBILITY];

        return in_array($name->toString(), $contracts, true);
    }

    /**
     * The row of the menu with the text, when its path is written out.
     *
     * @param  string  $text
     * @param  NavigationSection  $section
     * @param  int  $position
     * @param  Option<mixed>  $path
     * @return Option<ExtensionMenuRowData>
     */
    private static function menuRowOf(string $text, NavigationSection $section, int $position, Option $path = new None()): Option
    {
        return $path->map(static fn (mixed $name): ExtensionMenuRowData => new ExtensionMenuRowData(
            (string) $name,
            $text,
            $section,
            $position,
        ));
    }
}
