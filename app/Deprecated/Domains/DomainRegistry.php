<?php

declare(strict_types=1);

namespace App\Deprecated\Domains;

use App\Deprecated\Bus\CommandOwner;
use App\Deprecated\Bus\Contracts\PipelineRunner;
use App\Deprecated\Domains\Bootstrap\Domain\DomainSwitchSetting;
use App\Deprecated\Domains\Exceptions\AmbiguousDomainRoot;
use App\Deprecated\Domains\Exceptions\DomainCycle;
use App\Deprecated\Domains\Exceptions\DomainListedTwice;
use App\Deprecated\Domains\Exceptions\DomainNotFound;
use App\Deprecated\Domains\Exceptions\RequiredDomainMissing;
use App\Deprecated\Http\Navigation\Declarations\DomainClient;
use App\Deprecated\Mcp\Contracts\McpRegistration;
use App\Deprecated\Settings\CoreSettingCatalogue;
use App\Deprecated\Settings\Declarations\ToggleGroup;
use App\Deprecated\Settings\Exceptions\SettingDeclarationInvalid;
use App\Deprecated\Settings\Setting\SettingRegistry;
use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\ShellRuleRegistry;
use App\Deprecated\Skills\Dtos\SkillConditionDefinition;
use App\Deprecated\Skills\Dtos\SkillOwner;
use App\Deprecated\Support\ClientDeclarationSet;
use App\Deprecated\Support\CommandRegistry;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\SearchSource;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use App\Deprecated\Domains\DomainEntry;

/**
 * Every registered domain by name, checked once when the list is read and never changed after.
 *
 * @deprecated
 */
final readonly class DomainRegistry
{
    /**
     * The environment value that names the domains a process boots, by class, separated by commas.
     */
    public const string BOOTED_DOMAINS = 'JOURNAL_BOOTED_DOMAINS';

    /**
     * What the switch of a domain with pages turns off.
     */
    public const string PAGES_SWITCH_HINT = 'When off, its pages are hidden and its commands refused. Nothing is deleted.';

    /**
     * What the switch of a domain with no page of its own turns off: agents reach it through their tools alone.
     */
    public const string TOOLS_SWITCH_HINT = 'It has no page of its own: agents use it through their tools, which are refused while it is off. Nothing is deleted.';

    /**
     * @param  array<string, DomainEntry>  $domainsByName
     */
    private function __construct(private array $domainsByName) {}

    /**
     * @param  list<string>  $classNames
     */
    public static function from(array $classNames): self
    {
        $domainsByName = self::entriesByName($classNames);

        self::assertRequirementsListed($domainsByName);

        foreach ($domainsByName as $entry) {
            self::refuseCycleFrom($domainsByName, $entry, []);
        }

        return new self($domainsByName);
    }

    /**
     * @return list<DomainEntry>
     */
    public function all(): array
    {
        return array_values($this->domainsByName);
    }

    /**
     * Each installed domain's name by its namespace.
     *
     * @return array<string, string>
     */
    public function namesByNamespace(): array
    {
        return array_column($this->all(), 'name', 'namespace');
    }

    /**
     * The installed domain whose namespace holds the class; none for a core class.
     *
     * @return Option<DomainEntry>
     */
    public function ownerOfClass(string $className): Option
    {
        foreach ($this->domainsByName as $entry) {
            if ($this->belongsToDomain($className, $entry)) {
                return new Some($entry);
            }
        }

        return None::create();
    }

    public function has(string $name): bool
    {
        return array_key_exists($name, $this->domainsByName);
    }

    public function get(string $name): DomainEntry
    {
        return $this->domainsByName[$name] ?? throw DomainNotFound::for($name);
    }

    /**
     * The navigation and menus every domain declares, checked together with Core's own; a domain that
     * declares none of them adds nothing.
     */
    public function clientDeclarations(DomainClient ...$coreDeclarations): ClientDeclarationSet
    {
        return ClientDeclarationSet::validate($this->clientOwners(...$coreDeclarations));
    }

    /**
     * @return list<DomainClient>
     */
    public function clientOwners(DomainClient ...$coreDeclarations): array
    {
        $domainDeclarations = array_map(fn (DomainEntry $entry) => $entry->client(), $this->all());

        return [
            ...array_values($coreDeclarations),
            ...$domainDeclarations,
        ];
    }

    /**
     * Every owner's commands and middleware, Core's first and then the domains in bootstrap/domains.php order, checked
     * together; start-up stops at the first wrong declaration.
     */
    public function commandDeclarations(CommandOwner $core, PipelineRunner $pipelines): CommandRegistry
    {
        $owners = [
            $core,
            ...array_map(fn (DomainEntry $entry) => $entry->commandOwner(), $this->all()),
        ];

        return CommandRegistry::from($owners, $pipelines);
    }

    /**
     * Every owner of skills, Core's first and then the domains in bootstrap/domains.php order.
     *
     * @return list<SkillOwner>
     */
    public function skillDeclarations(SkillOwner $core): array
    {
        return [
            $core,
            ...array_map(fn (DomainEntry $entry) => $entry->skillOwner(), $this->all()),
        ];
    }

    /**
     * Every domain's named skill condition types, by domain name, in bootstrap/domains.php order.
     *
     * @return array<string, list<SkillConditionDefinition>>
     */
    public function skillConditionDeclarations(): array
    {
        $byOwner = [];

        foreach ($this->all() as $entry) {
            $byOwner[$entry->name] = $entry->skillConditions();
        }

        return $byOwner;
    }

    /**
     * Every domain's search sources, by domain name, in bootstrap/domains.php order.
     *
     * @return array<string, list<SearchSource>>
     */
    public function searchableDeclarations(): array
    {
        $byOwner = [];

        foreach ($this->all() as $entry) {
            $byOwner[$entry->name] = $entry->searchSources();
        }

        return $byOwner;
    }

    /**
     * Core's built-in command rules with every domain's own, which wait for review.
     *
     * @param  list<ShellRule>  $coreRules
     */
    public function commandRules(array $coreRules): ShellRuleRegistry
    {
        $groups = array_map(fn (DomainEntry $entry) => $entry->commandRules(), $this->all());
        $domainRules = array_merge(...$groups);

        return ShellRuleRegistry::from([...$coreRules, ...$domainRules]);
    }

    /**
     * Adds every domain's MCP tools and resources to the registration, in bootstrap/domains.php order.
     */
    public function registerMcpToolsIn(McpRegistration $registration): void
    {
        foreach ($this->all() as $entry) {
            $entry->registerMcpToolsIn($registration);
        }
    }

    /**
     * The key of a domain's switch in Settings, which is also the section that shows it.
     */
    public static function switchKeyOf(string $domainName): string
    {
        return 'domain_'.strtolower($domainName);
    }

    /**
     * Every owner's settings, Core's first and then the domains in bootstrap/domains.php order, checked together, with
     * one Core switch per domain keyed domain_<name>, on by default, whose hint says whether the domain has pages.
     * Start-up stops at the first wrong declaration.
     *
     * @throws SettingDeclarationInvalid
     */
    public function domainSwitches(FileService $files): DomainSwitchSetting
    {
        $groups = [];

        foreach ($this->all() as $entry) {
            $switchKey = self::switchKeyOf($entry->name);

            $description = $entry->hasPages($files) ? self::PAGES_SWITCH_HINT : self::TOOLS_SWITCH_HINT;

            $groups[$entry->name] = ToggleGroup::make(
                $switchKey,
                $entry->name,
                true,
                [],
                $description,
            );
        }

        return new DomainSwitchSetting($groups);
    }

    /**
     * @return array<string, string>
     */
    public function switchDescriptions(): array
    {
        $descriptions = [];

        foreach ($this->all() as $entry) {
            $descriptions[self::switchKeyOf($entry->name)] = $entry->domain->description();
        }

        return $descriptions;
    }

    public function settingDeclarations(CoreSettingCatalogue $core): SettingRegistry
    {
        $definitions = [SettingRegistry::CORE => $core];

        foreach ($this->all() as $entry) {
            if ($this->hasDuplicateDefinition($definitions, $entry)) {
                throw SettingDeclarationInvalid::ownerTwice($entry->name);
            }

            $definitions[$entry->name] = $entry->settings;
        }

        return SettingRegistry::from($definitions);
    }

    /**
     * @return list<string>
     */
    public function listenerFolders(): array
    {
        return array_map(fn (DomainEntry $entry) => $entry->listenerFolder(), $this->all());
    }

    /**
     * Walks the required and the installed optionally required domains depth first and throws when the walk reaches a
     * domain already on its path.
     *
     * @param  array<string, DomainEntry>  $domainsByName
     * @param  list<string>  $path
     */
    private static function refuseCycleFrom(array $domainsByName, DomainEntry $entry, array $path): void
    {
        $position = array_search($entry->name, $path, true);

        if ($position !== false) {
            throw DomainCycle::for([...array_slice($path, $position), $entry->name]);
        }

        $requiredNames = array_map(DomainEntry::nameOf(...), [...$entry->requires, ...$entry->optionalRequires]);
        $installedNames = array_filter($requiredNames, static fn (string $name) => array_key_exists($name, $domainsByName));

        foreach ($installedNames as $requiredName) {
            $requiredEntry = $domainsByName[$requiredName];

            self::refuseCycleFrom(
                $domainsByName,
                $requiredEntry,
                [...$path, $entry->name],
            );
        }
    }

    /**
     * The domain classes the project installs, in the order bootstrap/domains.php lists them.
     *
     * @return list<class-string<Domain>>
     */
    public static function installedClasses(string $basePath): array
    {
        return require $basePath.'/bootstrap/domains.php';
    }

    /**
     * The installed domain classes this process boots: all of them, unless JOURNAL_BOOTED_DOMAINS names a part, as a
     * test does to boot core alone or one domain with those it requires. An empty name list boots none.
     *
     * @return list<class-string<Domain>>
     */
    public static function bootedClasses(string $basePath): array
    {
        $installed = self::installedClasses($basePath);
        $named = $_SERVER[self::BOOTED_DOMAINS] ?? getenv(self::BOOTED_DOMAINS);

        if (! self::isNamedText($named)) {
            return $installed;
        }

        $names = explode(',', $named);
        $booted = array_filter($names);
        $selected = array_filter($installed, fn (string $class) => in_array($class, $booted, true));

        return array_values($selected);
    }

    /**
     * @param  list<string>  $classNames
     * @return array<string, DomainEntry>
     */
    private static function entriesByName(array $classNames): array
    {
        $domainsByName = [];

        foreach ($classNames as $className) {
            $entry = DomainEntry::fromClass($className);

            if (self::hasDuplicateDomainName($entry, $domainsByName)) {
                throw DomainListedTwice::for($entry->name);
            }

            foreach ($domainsByName as $listedDomain) {
                if ($listedDomain->overlaps($entry)) {
                    throw AmbiguousDomainRoot::between($listedDomain->name, $entry->name);
                }
            }

            $domainsByName[$entry->name] = $entry;
        }

        return $domainsByName;
    }

    /** @param array<string, DomainEntry> $domainsByName */
    private static function assertRequirementsListed(array $domainsByName): void
    {
        $listedClasses = array_map(fn (DomainEntry $entry) => $entry->className(), $domainsByName);

        foreach ($domainsByName as $entry) {
            foreach ($entry->requires as $requiredClass) {
                if (! self::listsRequiredClass($requiredClass, $listedClasses)) {
                    throw RequiredDomainMissing::for($entry->name, DomainEntry::nameOf($requiredClass));
                }
            }
        }
    }

    /** @phpstan-assert-if-true string $named */
    private static function isNamedText(mixed $named): bool
    {
        return is_string($named);
    }

    private function belongsToDomain(string $className, DomainEntry $entry): bool
    {
        return str_starts_with($className, $entry->namespace.'\\');
    }

    /** @param  array<array-key, mixed>  $definitions */
    private function hasDuplicateDefinition(array $definitions, DomainEntry $entry): bool
    {
        return isset($definitions[$entry->name]);
    }

    /** @param  array<array-key, mixed>  $domainsByName */
    private static function hasDuplicateDomainName(DomainEntry $entry, array $domainsByName): bool
    {
        return array_key_exists($entry->name, $domainsByName);
    }

    /** @param  array<array-key, mixed>  $listedClasses */
    private static function listsRequiredClass(string $class, array $listedClasses): bool
    {
        return in_array($class, $listedClasses, true);
    }
}
