<?php

declare(strict_types=1);

namespace App\Domains;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Assignments\AssigneeDefinition;
use App\Assignments\Contracts\AssignableContributor;
use App\Assignments\Contracts\AssignableProvider;
use App\Assignments\Contracts\AssigneeContributor;
use App\Bus\CommandOwner;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandMiddlewareProvider;
use App\Bus\Contracts\CommandProvider;
use App\Bus\Contracts\CommandRuleProvider;
use App\Bus\MiddlewareDeclaration;
use App\Domains\Bootstrap\TraitRequirementCheck;
use App\Domains\Exceptions\DomainRequiresItself;
use App\Domains\Exceptions\NotADomain;
use App\Domains\Exceptions\RequiredDomainTwice;
use App\Domains\Exceptions\SkillConditionRefused;
use App\Domains\Exceptions\SkillDeclarationRefused;
use App\Domains\Exceptions\TraitInterfaceMissing;
use App\Http\Navigation\Declarations\DomainClient;
use App\Http\Navigation\Declarations\Menu;
use App\Http\Navigation\Declarations\MenuItem;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Declarations\SidebarGroup;
use App\Mcp\Contracts\McpRegistration;
use App\Mcp\Contracts\McpToolProvider;
use App\Records\Contracts\BaseStateProvider;
use App\Records\Contracts\LinkRecordProvider;
use App\Records\Contracts\RecordProvider;
use App\Records\Contracts\ShareRecordContributor;
use App\Records\Contracts\StateProvider;
use App\Records\Dtos\ShareRecordDefinition;
use App\Settings\Contracts\SettingsDefinition;
use App\Settings\Contracts\SettingsProvider;
use App\Settings\EmptySettingsDefinition;
use App\Shell\Data\RuleScope;
use App\Shell\Data\ShellRule;
use App\Skills\Contracts\Skill;
use App\Skills\Contracts\SkillConditionProvider;
use App\Skills\Contracts\SkillProvider;
use App\Skills\Dtos\SkillConditionDefinition;
use App\Skills\Dtos\SkillOwner;
use App\States\AgentState;
use App\States\Contracts\Work\IncomingWork;
use App\States\Contracts\Work\IncomingWorkProvider;
use App\Support\Files\Contracts\FileService;
use App\Support\ProjectCode;
use App\Support\Reflection\Reflector;
use App\Support\SearchSource;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * One registered domain: its name, namespace and folder, read from its Domain class.
 */
final readonly class DomainEntry
{
    /**
     * @param  list<class-string<Domain>>  $requires
     * @param  list<class-string<Domain>>  $optionalRequires
     * @param  list<class-string<Skill>>  $skills
     * @param  list<SkillConditionDefinition>  $skillConditions
     */
    private function __construct(
        public string $name,
        public string $namespace,
        public string $folder,
        public Domain $domain,
        public array $requires,
        public array $optionalRequires,
        public SettingsDefinition $settings,
        private array $skills,
        private array $skillConditions,
    ) {}

    /**
     * Reads a Domain class and refuses a declaration the application cannot start with.
     */
    public static function fromClass(string $className): self
    {
        if (! Reflector::factory()->isSubclassOf($className, Domain::class)) {
            throw NotADomain::for($className);
        }

        $class = Reflector::of($className);

        if ($class->fileName()->isEmpty()) {
            throw NotADomain::for($className);
        }

        $file = $class->fileName()->get();
        $domain = $class->newInstance();

        return self::fromDefinition($className, $class, $file, $domain);
    }

    /**
     * The domain name: the last segment of the Domain class namespace.
     */
    public static function nameOf(string $className): string
    {
        return Str::afterLast(Str::beforeLast($className, '\\'), '\\');
    }

    public function className(): string
    {
        return $this->domain::class;
    }

    public function ownsName(string $name): bool
    {
        $qualified = ltrim($name, '\\');

        return stripos($qualified, $this->namespace.'\\') === 0;
    }

    /**
     * Whether this domain's namespace or folder lies inside the other's, or the other way round.
     */
    public function overlaps(self $other): bool
    {
        return $this->ownsName($other->namespace.'\\') || $other->ownsName($this->namespace.'\\')
            || strcasecmp($this->namespace, $other->namespace) === 0
            || $this->holdsFile($other->folder) || $other->holdsFile($this->folder) || $this->folder === $other->folder;
    }

    public function holdsListenerFile(string $path): bool
    {
        return str_starts_with($path, $this->listenerFolder().DIRECTORY_SEPARATOR);
    }

    public function holdsFile(string $path): bool
    {
        return str_starts_with($path, $this->folder.DIRECTORY_SEPARATOR);
    }

    public function requiresDomain(self $other): bool
    {
        return in_array($other->className(), $this->requires, true);
    }

    public function hasOptionalRequirement(self $other): bool
    {
        return in_array($other->className(), $this->optionalRequires, true);
    }

    /**
     * The names of the domains this domain requires.
     *
     * @return list<string>
     */
    public function requiredNames(): array
    {
        return array_map(self::nameOf(...), $this->requires);
    }

    /**
     * Where the domain's JavaScript, TypeScript and Vue files sit: resources/js beside src in a package, as a Laravel
     * project keeps them, or Resources/js in a flat test module's folder.
     */
    public function scriptFolder(): string
    {
        return $this->laidOutFolder('resources/js', 'Resources/js');
    }

    /**
     * Whether the domain draws pages of its own: its script folder holds the pages Inertia renders, whether or not the
     * sidebar names one of them.
     */
    public function hasPages(FileService $files): bool
    {
        return $files->isFolder($files->filePathOf($this->scriptFolder().'/pages'));
    }

    /**
     * Whether the domain is a package whose code sits in src, as every domain in domain/<Name> is.
     */
    private function isPackage(): bool
    {
        return basename($this->folder) === 'src';
    }

    /**
     * A folder of the domain's own layout: the package path beside src in a package, or the module path in the class
     * folder of a flat test module.
     */
    private function laidOutFolder(string $packagePath, string $modulePath): string
    {
        if ($this->isPackage()) {
            return dirname($this->folder).'/'.$packagePath;
        }

        return $this->folder.'/'.$modulePath;
    }

    /**
     * The service providers the domain keeps in its Providers folder, registered only when the domain boots.
     *
     * @return list<class-string<ServiceProvider>>
     */
    public function providers(): array
    {
        return ProjectCode::in($this->folder.'/Providers', ServiceProvider::class);
    }

    public function listenerFolder(): string
    {
        return $this->folder.'/Listeners';
    }

    /**
     * Where the domain's migrations sit: Laravel's database/migrations beside src in a package, or Database/Migrations
     * in a flat test module's folder.
     */
    public function migrationFolder(): string
    {
        return $this->laidOutFolder('database/migrations', 'Database/Migrations');
    }

    /**
     * Refuses a domain named both as required and as optionally required.
     *
     * @param  list<class-string<Domain>>  $requires
     * @param  list<class-string<Domain>>  $optionalRequires
     */
    private static function assertRequiredOnce(string $name, array $requires, array $optionalRequires): void
    {
        $both = array_values(array_intersect($requires, $optionalRequires));

        if (self::hasConflictingDeclarations($both)) {
            throw RequiredDomainTwice::for($name, self::nameOf($both[0]));
        }
    }

    /**
     * @param  list<string>  $requires  class names, each refused unless it is another domain
     * @return list<class-string<Domain>>
     */
    private static function checkedRequirements(string $name, string $className, array $requires): array
    {
        foreach ($requires as $requiredClass) {
            if (! Reflector::factory()->isSubclassOf($requiredClass, Domain::class)) {
                throw NotADomain::for($requiredClass);
            }
        }

        return self::distinctRequirements($name, $className, $requires);
    }

    /**
     * @param  list<class-string<Domain>>  $requires
     * @return list<class-string<Domain>>
     */
    private static function distinctRequirements(string $name, string $className, array $requires): array
    {
        $seen = [];

        foreach ($requires as $requiredClass) {
            if (self::namesRequiredDomain($requiredClass, $className)) {
                throw DomainRequiresItself::for($name);
            }

            if (self::hasSeenRequiredClass($requiredClass, $seen)) {
                throw RequiredDomainTwice::for($name, self::nameOf($requiredClass));
            }

            $seen[] = $requiredClass;
        }

        return $seen;
    }

    /**
     * Refuses a declared skill class that is missing, does not implement Skill or lies outside the domain's namespace.
     *
     * @param  list<string>  $skills  class names, each refused unless it is a skill in the domain's own package
     * @return list<class-string<Skill>>
     */
    private static function checkedSkills(string $name, string $namespace, array $skills): array
    {
        $checked = [];

        foreach ($skills as $class) {
            if (self::hasInvalidDeclarationClass($class)) {
                throw SkillDeclarationRefused::for($name, $class, 'no such class exists');
            }

            if (! Reflector::factory()->isSubclassOf($class, Skill::class)) {
                throw SkillDeclarationRefused::for($name, $class, 'it does not implement '.Skill::class);
            }

            if (self::hasForeignDeclarationClass($class, $namespace)) {
                throw SkillDeclarationRefused::for($name, $class, 'it lies outside the domain\'s own package');
            }

            $checked[] = $class;
        }

        return $checked;
    }

    /**
     * Refuses a condition registration whose key lacks the domain's prefix or comes twice, or whose version is below 1;
     * its parameter and evaluator classes are typed by the definition itself.
     *
     * @param  list<SkillConditionDefinition>  $definitions
     * @return list<SkillConditionDefinition>
     */
    private static function checkedSkillConditions(string $name, array $definitions): array
    {
        $prefix = Str::kebab($name).'.';
        $seen = [];

        foreach ($definitions as $definition) {
            $key = $definition->key;

            $reason = match (true) {
                ! str_starts_with($key, $prefix) || preg_match(
                    '/^[a-z0-9]+(-[a-z0-9]+)*\.[a-z0-9]+(-[a-z0-9]+)*$/D',
                    $key,
                ) !== 1 => "its key does not start with {$prefix}",
                in_array($key, $seen, true) => 'it registers that key twice',
                $definition->version < 1 => 'its version is below 1',
                default => null,
            };

            if ($reason !== null) {
                throw SkillConditionRefused::for($name, $key, $reason);
            }

            $seen[] = $key;
        }

        return $definitions;
    }

    /**
     * The named condition types this domain registers, checked when it was registered; none without
     * SkillConditionProvider.
     *
     * @return list<SkillConditionDefinition>
     */
    public function skillConditions(): array
    {
        return $this->skillConditions;
    }

    /**
     * The skill classes this domain declares, checked when it was registered; none without SkillProvider.
     *
     * @return list<class-string<Skill>>
     */
    public function skills(): array
    {
        return $this->skills;
    }

    /**
     * This domain as a supplier of skills: its name, its package folder and the skill classes it declares; a package in
     * domain/ is first-party, anything else a module.
     */
    public function skillOwner(): SkillOwner
    {
        $sourceRoot = $this->sourceRoot();

        $isFirstParty = str_starts_with($sourceRoot, base_path('domain').DIRECTORY_SEPARATOR);

        return new SkillOwner(
            $this->name,
            $sourceRoot,
            $this->skills,
            $isFirstParty,
        );
    }

    /**
     * The navigation, menus and types this domain declares, as Core's client declarations read them.
     */
    public function client(): DomainClient
    {
        return DomainClient::of($this->domain, $this->name, $this->namespace, $this->scriptFolder());
    }

    /**
     * The given navigation, menus and types as this domain's, whatever the domain itself declares.
     *
     * @param  list<NavigationItem>  $navigation
     * @param  list<SidebarGroup>  $sidebarGroups
     * @param  list<Menu>  $menus
     * @param  list<MenuItem>  $menuItems
     * @param  list<class-string>  $types
     */
    public function declaring(
        array $navigation = [],
        array $sidebarGroups = [],
        array $menus = [],
        array $menuItems = [],
        array $types = [],
    ): DomainClient {
        return DomainClient::declaring(
            $this->name,
            $this->namespace,
            $this->scriptFolder(),
            $navigation,
            sidebarGroups: $sidebarGroups,
            menus: $menus,
            menuItems: $menuItems,
            types: $types,
        );
    }

    /**
     * The record types this domain lets Core read and link, each with its provider; none without LinkRecordProvider.
     *
     * @return array<string, class-string<RecordProvider>>
     */
    public function linkRecords(): array
    {
        return $this->provided(LinkRecordProvider::class)
            ->map(fn (LinkRecordProvider $domain) => $domain->linkRecords())
            ->getOrElse([]);
    }

    /**
     * The record types this domain lets actors hold, each with its provider; none when it declares no
     * AssignableContributor.
     *
     * @return array<string, class-string<AssignableProvider>>
     */
    public function assignableRecords(): array
    {
        return $this->provided(AssignableContributor::class)
            ->map(fn (AssignableContributor $domain) => $domain->assignableRecords())
            ->getOrElse([]);
    }

    /**
     * The incoming work this domain's hooks accept; none without IncomingWorkProvider.
     *
     * @return list<class-string<IncomingWork>>
     */
    public function incomingWork(): array
    {
        return $this->provided(IncomingWorkProvider::class)
            ->map(fn (IncomingWorkProvider $domain) => $domain->incomingWork())
            ->getOrElse([]);
    }

    /**
     * The records this domain lets owners share, each with its provider; none without ShareRecordContributor.
     *
     * @return list<ShareRecordDefinition>
     */
    public function shareRecords(): array
    {
        return $this->provided(ShareRecordContributor::class)
            ->map(fn (ShareRecordContributor $domain) => $domain->shareRecords())
            ->getOrElse([]);
    }

    /**
     * The policies this domain registers; none without PolicyProvider.
     *
     * @return list<PolicyDefinition>
     */
    public function policies(): array
    {
        return $this->provided(PolicyProvider::class)
            ->map(fn (PolicyProvider $domain) => $domain->policies())
            ->getOrElse([]);
    }

    /**
     * Adds this domain's MCP tools, resources and overview sections to the registration; none without McpToolProvider.
     */
    public function registerMcpToolsIn(McpRegistration $registration): void
    {
        $provided = $this->provided(McpToolProvider::class);

        if ($provided->isEmpty()) {
            return;
        }

        $domain = $provided->get();

        foreach ($domain->mcpTools() as $tool) {
            $registration->registerTool($tool);
        }

        $this->registerMcpReadContributions($domain, $registration);
    }

    /**
     * The sources this domain offers to search, as its Domain class declares them.
     *
     * @return list<SearchSource>
     */
    public function searchSources(): array
    {
        return $this->domain->searchSources();
    }

    /**
     * Runs this domain's bootstrappers one by one, each built by the container, once its traits found what they
     * need of it.
     *
     * @throws TraitInterfaceMissing
     */
    public function boot(Container $container): void
    {
        $container->make(TraitRequirementCheck::class)->assertMetBy($this->domain::class);

        foreach ($this->domain->bootSteps() as $bootstrapper) {
            $container->make($bootstrapper)($this);
        }
    }

    /**
     * The agent state classes this domain declares; none when it declares no StateProvider.
     *
     * @return list<class-string<AgentState>>
     */
    public function states(): array
    {
        return $this->provided(StateProvider::class)
            ->map(fn (StateProvider $domain) => $domain->states())
            ->getOrElse([]);
    }

    /**
     * The states every session opens with right above the root, from this domain; none when it declares no
     * BaseStateProvider.
     *
     * @return list<class-string<AgentState>>
     */
    public function baseStates(): array
    {
        return $this->provided(BaseStateProvider::class)
            ->map(fn (BaseStateProvider $domain) => $domain->baseStates())
            ->getOrElse([]);
    }

    /**
     * The holders of records this domain adds; none when it declares no AssigneeContributor.
     *
     * @return list<AssigneeDefinition>
     */
    public function assignees(): array
    {
        return $this->provided(AssigneeContributor::class)
            ->map(fn (AssigneeContributor $domain) => $domain->assignees())
            ->getOrElse([]);
    }

    /**
     * The command rules this domain declares for its own drivers, owned by it as a module so they wait for review;
     * none without CommandRuleProvider.
     *
     * @return list<ShellRule>
     */
    public function commandRules(): array
    {
        $scope = RuleScope::module($this->name, '');

        return $this->provided(CommandRuleProvider::class)
            ->map(fn (CommandRuleProvider $domain) => $this->ownedCommandRules($domain, $scope))
            ->getOrElse([]);
    }

    /**
     * This domain as an owner of commands: the commands and middleware it declares and the owners it requires. A domain
     * that declares neither capability owns no commands.
     */
    public function commandOwner(): CommandOwner
    {
        $domainClass = $this->className();
        $commands = $this->commands();
        $middleware = $this->commandMiddleware();
        $requires = array_map(self::nameOf(...), $this->requires);

        return new CommandOwner(
            name: $this->name,
            namespace: $this->namespace,
            domainClass: $domainClass,
            commands: $commands,
            middleware: $middleware,
            requires: $requires,
        );
    }

    /**
     * The commands the domain keeps in its Commands folder, with any it provides from elsewhere.
     *
     * @return list<class-string>
     */
    private function commands(): array
    {
        $provided = $this->provided(CommandProvider::class)
            ->map(fn (CommandProvider $domain) => $domain->commands())
            ->getOrElse([]);

        $commands = array_unique([...ProjectCode::in($this->folder.'/Commands/*', Command::class), ...$provided]);

        return array_values($commands);
    }

    /**
     * @return list<MiddlewareDeclaration>
     */
    private function commandMiddleware(): array
    {
        return $this->provided(CommandMiddlewareProvider::class)
            ->map(fn (CommandMiddlewareProvider $domain) => $domain->commandMiddleware())
            ->getOrElse([]);
    }

    /**
     * The domain as the capability contract, when it declares that capability; another domain reads the capabilities
     * of its own contracts this way.
     *
     * @template TCapability of object
     *
     * @param  class-string<TCapability>  $contract
     * @return Option<TCapability>
     */
    public function provided(string $contract): Option
    {
        if (Reflector::of($contract)->isInstance($this->domain)) {
            return new Some($this->domain);
        }

        return None::create();
    }

    private function sourceRoot(): string
    {
        if (! $this->isPackage()) {
            return $this->folder;
        }

        return dirname($this->folder);
    }

    /**
     * @return list<class-string<Skill>>
     */
    private static function providedSkills(Domain $domain, string $name, string $namespace): array
    {
        if (! self::isSkillProvider($domain)) {
            return [];
        }

        return self::checkedSkills($name, $namespace, $domain->skills());
    }

    /**
     * @return list<SkillConditionDefinition>
     */
    private static function providedSkillConditions(Domain $domain, string $name): array
    {
        if (! self::isSkillConditionProvider($domain)) {
            return [];
        }

        return self::checkedSkillConditions(
            $name,
            $domain->skillConditions(),
        );
    }

    /**
     * @return list<ShellRule>
     */
    private function ownedCommandRules(CommandRuleProvider $domain, RuleScope $scope): array
    {
        return array_map(
            fn (ShellRule $rule) => $rule->ownedBy($scope, $rule->revision),
            $domain->commandRules(),
        );
    }

    /**
     * @param  Reflector<Domain>  $class
     */
    private static function fromDefinition(string $className, Reflector $class, string $file, Domain $domain): self
    {
        $name = self::nameOf($className);
        $namespace = $class->namespaceName();

        $folder = dirname($file);
        $requires = self::checkedRequirements($name, $className, $domain->requires());
        $optionalRequires = self::distinctRequirements($name, $className, $domain->optionalRequires());
        self::assertRequiredOnce($name, $requires, $optionalRequires);
        $settings = self::settingsOf($domain);
        $skills = self::providedSkills($domain, $name, $namespace);

        $skillConditions = self::providedSkillConditions($domain, $name);

        return new self(
            name: $name,
            namespace: $namespace,
            folder: $folder,
            domain: $domain,
            requires: $requires,
            optionalRequires: $optionalRequires,
            settings: $settings,
            skills: $skills,
            skillConditions: $skillConditions,
        );
    }

    private static function settingsOf(Domain $domain): SettingsDefinition
    {
        if (self::isSettingsProvider($domain)) {
            return $domain->settings();
        }

        return new EmptySettingsDefinition();
    }

    private function registerMcpReadContributions(McpToolProvider $domain, McpRegistration $registration): void
    {
        foreach ($domain->mcpResources() as $resource) {
            $registration->registerResource($resource);
        }

        foreach ($domain->overviewContributions() as $contribution) {
            $registration->registerOverviewContribution($contribution);
        }
    }

    /** @phpstan-assert-if-true SkillProvider $domain */
    private static function isSkillProvider(Domain $domain): bool
    {
        return $domain instanceof SkillProvider;
    }

    /** @phpstan-assert-if-true SkillConditionProvider $domain */
    private static function isSkillConditionProvider(Domain $domain): bool
    {
        return $domain instanceof SkillConditionProvider;
    }

    /** @phpstan-assert-if-true SettingsProvider $domain */
    private static function isSettingsProvider(Domain $domain): bool
    {
        return $domain instanceof SettingsProvider;
    }

    /** @phpstan-assert-if-true !array{} $both */
    private static function hasConflictingDeclarations(mixed $both): bool
    {
        return $both !== [];
    }

    private static function namesRequiredDomain(string $requiredClass, string $className): bool
    {
        return $requiredClass === $className;
    }

    /** @param  array<array-key, mixed>  $seen */
    private static function hasSeenRequiredClass(string $requiredClass, array $seen): bool
    {
        return in_array($requiredClass, $seen, true);
    }

    private static function hasInvalidDeclarationClass(string $class): bool
    {
        return ! Reflector::exists($class) || Reflector::of($class)->not()->isClass();
    }

    private static function hasForeignDeclarationClass(string $class, string $namespace): bool
    {
        return stripos(ltrim($class, '\\'), $namespace.'\\') !== 0;
    }
}
