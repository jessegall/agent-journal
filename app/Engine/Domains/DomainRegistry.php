<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Exceptions\CircularDomainRequirement;
use App\Engine\Domains\Exceptions\DependencyRefused;
use App\Engine\DomainSwitches\SwitchedOffDomainReader;
use App\Engine\Options\Option;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;

/**
 * The domains the journal lists and runs: every core domain under domain/Core, then the domains config/journal.php
 * enables by their class, without those a user switched off.
 */
final class DomainRegistry
{
    /**
     * The domains that run, worked out once.
     *
     * @var list<Domain>
     */
    private array $domains;

    /**
     * Every listed domain whose code is there, on or off, made once.
     *
     * @var list<Domain>
     */
    private array $listed;

    /**
     * The classes the running domains disable, worked out with those domains.
     *
     * @var list<class-string>
     */
    private array $disabled = [];

    /**
     * Whether each class requested can be used, by its name.
     *
     * @var array<string, bool>
     */
    private array $loaded = [];

    /**
     * @param  list<class-string<Domain>>  $classes  the enabled domains outside core
     * @param  Filesystem  $files
     * @param  string  $coreFolder
     * @param  ReflectorFactory  $reflectors
     * @param  SwitchedOffDomainReader  $switches
     * @param  LoggerInterface  $log  where a listed domain whose code is gone is written down
     * @param  DomainClassFacts  $facts
     */
    public function __construct(
        private readonly array $classes,
        private readonly Filesystem $files,
        private readonly string $coreFolder,
        private readonly ReflectorFactory $reflectors,
        private readonly SwitchedOffDomainReader $switches,
        private readonly LoggerInterface $log,
        private readonly DomainClassFacts $facts = new DomainClassFacts(),
    ) {}

    /**
     * Each enabled domain that is not switched off and whose required domains run too, made by the container. A domain
     * that requires a missing or switched-off domain is left out, and so is every domain that requires that one.
     *
     * @return list<Domain>
     */
    public function domains(): array
    {
        return $this->domains ??= $this->runningDomains();
    }

    /**
     * Every listed domain whose code is there, on or off, made by the container: the core domains, then the enabled
     * ones. A listed domain whose code is gone is left out with a line in the log; domains that name each other in a
     * circle are refused.
     *
     * @return list<Domain>
     */
    public function listed(): array
    {
        return $this->listed ??= $this->presentDomains();
    }

    /**
     * Every listed domain a user can switch, in the order of their titles.
     *
     * @return list<Domain>
     */
    public function switchableByTitle(): array
    {
        $domains = array_values(array_filter($this->listed(), $this->isSwitchable(...)));

        usort($domains, static fn (Domain $first, Domain $second): int => $first->title() <=> $second->title());

        return $domains;
    }

    /**
     * Every listed domain whose required domains are listed too, on or off: the domains whose tables an installation
     * keeps up to date, so a domain switched on again finds its tables as its code expects them.
     *
     * @return list<Domain>
     */
    public function installable(): array
    {
        return self::withEveryRequirementMet($this->listed());
    }

    /**
     * The listed domain the key names, on or off; none for a key no listed domain has.
     *
     * @param  string  $key
     * @return Option<Domain>
     */
    public function listedOf(string $key): Option
    {
        $domain = array_find($this->listed(), static fn (Domain $listed): bool => self::keyOf($listed) === $key);

        return Option::fromValue($domain);
    }

    /**
     * Whether a user can switch the domain alone: not one of an extension of several, and not while another domain
     * disables it or one it requires.
     */
    public function isSwitchable(Domain $domain): bool
    {
        if (DomainFolder::isOfExtension($domain::class)) {
            return false;
        }

        $needed = [$domain::class, ...$this->requiredClassesOf($domain, [])];

        return ! array_any($needed, $this->isDisabled(...));
    }

    /**
     * The key of a domain in an address: its name in kebab case, such as box-labels.
     */
    public static function keyOf(Domain $domain): string
    {
        $ofItsClass = Str::beforeLast(class_basename($domain), 'Domain');

        $name = DomainFolder::find($domain::class)
            ->map(static fn (): string => DomainFolder::nameOf($domain::class))
            ->getOrElse($ofItsClass);

        return Str::kebab($name);
    }

    /**
     * Every listed domain the domain requires, followed through: those it requires, and those they require in turn.
     *
     * @param  Domain  $domain
     * @return list<Domain>
     */
    public function requirementsOf(Domain $domain): array
    {
        $classes = $this->requiredClassesOf($domain, []);
        $required = [];

        foreach ($this->listed() as $listed) {
            if (in_array($listed::class, $classes, true)) {
                $required[] = $listed;
            }
        }

        return $required;
    }

    /**
     * The listed domains of the classes, in the order they are listed.
     *
     * @param  list<string>  $classes
     * @return list<Domain>
     */
    public function domainsOf(array $classes): array
    {
        return array_values(array_filter(
            $this->listed(),
            static fn (Domain $domain): bool => in_array($domain::class, $classes, true),
        ));
    }

    /**
     * Every listed domain that one of these requires, followed through, without these themselves.
     *
     * @param  list<Domain>  $domains
     * @return list<Domain>
     */
    public function requirementsOfAll(array $domains): array
    {
        return self::othersOf($domains, array_map($this->requirementsOf(...), $domains));
    }

    /**
     * Every listed domain that requires one of these, followed through, without these themselves.
     *
     * @param  list<Domain>  $domains
     * @return list<Domain>
     */
    public function dependantsOfAll(array $domains): array
    {
        return self::othersOf($domains, array_map($this->dependantsOf(...), $domains));
    }

    /**
     * The domains of the lists, each once, without the given ones.
     *
     * @param  list<Domain>  $without
     * @param  list<list<Domain>>  $lists
     * @return list<Domain>
     */
    private static function othersOf(array $without, array $lists): array
    {
        $others = [];

        foreach (array_merge([], ...$lists) as $domain) {
            if (! in_array($domain, $without, true)) {
                $others[$domain::class] = $domain;
            }
        }

        return array_values($others);
    }

    /**
     * Every listed domain that requires the domain, followed through: those that go off with it.
     *
     * @param  Domain  $domain
     * @return list<Domain>
     */
    public function dependantsOf(Domain $domain): array
    {
        $dependants = [];

        foreach ($this->listed() as $listed) {
            if ($this->requires($listed, $domain)) {
                $dependants[] = $listed;
            }
        }

        return $dependants;
    }

    /**
     * Whether the class can be used: no running domain disables it, and every domain it needs beside those its own domain
     * requires runs. A class that does not load counts as used, so the fault shows where it is used, unless the type it
     * misses is of an optional domain that is deleted.
     *
     * @param  class-string  $class
     * @return bool
     */
    public function loads(string $class): bool
    {
        return $this->loaded[$class] ??= $this->canLoad($class);
    }

    /**
     * The class of every domain the journal lists: the core domains, then the enabled ones, on or off.
     *
     * @return list<string>
     */
    public function classes(): array
    {
        return [...$this->facts->coreClassesIn($this->coreFolder, $this->files), ...$this->classes];
    }

    /**
     * Whether the class can be used now, worked out anew.
     *
     * @param  class-string  $class
     * @return bool
     */
    private function canLoad(string $class): bool
    {
        if ($this->isDisabled($class)) {
            return false;
        }

        foreach ($this->facts->missingFrom($class) as $missing) {
            return ! $this->missesDeletedDomainOfOwner($class, $missing);
        }

        return $this->hasOptionalDomainsOf($class);
    }

    /**
     * Whether the domain is one of those that run.
     */
    public function runs(string $domain): bool
    {
        return array_any($this->domains(), static fn (Domain $running): bool => $running::class === $domain);
    }

    /**
     * Whether every domain the class is marked for runs.
     *
     * @param  class-string  $class
     * @return bool
     */
    private function hasOptionalDomainsOf(string $class): bool
    {
        foreach ($this->facts->optionalFor($class, $this->reflectors) as $domain) {
            if (! $this->runs($domain)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether the type the class misses belongs to a domain whose code is deleted and that the class's own domain has
     * something extra for, the one reason a class it names cannot load. Any other missing type, also beside such a
     * domain, is a wrong name, and the class is used, to fail where it is named.
     */
    private function missesDeletedDomainOfOwner(string $class, string $missing): bool
    {
        foreach ($this->domains() as $domain) {
            $namespace = Str::beforeLast($domain::class, '\\');

            if (str_starts_with($class, "{$namespace}\\")) {
                $optional = $domain->dependencies()->optional;

                return array_any($optional, $this->isDeletedOwnerOf(?, $missing));
            }
        }

        return false;
    }

    /**
     * Whether the code of the domain is gone and the type lies in its namespace.
     */
    private function isDeletedOwnerOf(string $domain, string $type): bool
    {
        $namespace = Str::beforeLast($domain, '\\');

        return str_starts_with($type, "{$namespace}\\") && $this->facts->missingFrom($domain)->isDefined();
    }

    /**
     * Whether a running domain disables the class.
     */
    private function isDisabled(string $class): bool
    {
        $this->domains();

        return in_array($class, $this->disabled, true);
    }

    /**
     * The listed domains that are not switched off, that no running domain disables, and whose requirements are met.
     *
     * @return list<Domain>
     */
    private function runningDomains(): array
    {
        $switchedOff = $this->switches->classes();
        $domains = [];

        foreach ($this->listed() as $listed) {
            if (! in_array($listed::class, $switchedOff, true)) {
                $domains[] = $listed;
            }
        }

        $running = self::withEveryRequirementMet($domains);

        // The generated routes and types are of the whole journal, whatever a package disables in it.
        if ($this->switches->skipsDatabase) {
            return $running;
        }

        foreach ($running as $domain) {
            $running = $this->withoutDisabledBy($domain, $running);
        }

        return $running;
    }

    /**
     * The running domains without those the domain disables and those that require them. A domain that no longer runs
     * itself, or that would take itself along, disables nothing.
     *
     * @param  Domain  $domain
     * @param  list<Domain>  $running
     * @return list<Domain>
     */
    private function withoutDisabledBy(Domain $domain, array $running): array
    {
        $disabled = $this->disabledBy($domain);

        $enabled = collect($running)
            ->reject(static fn (Domain $other): bool => in_array($other::class, $disabled, true));

        $left = self::withEveryRequirementMet($enabled->values()->all());

        if ($disabled === [] || ! in_array($domain, $left, true)) {
            return $running;
        }

        $this->disabled = [...$this->disabled, ...$disabled];

        return $left;
    }

    /**
     * The classes the domain says it disables.
     *
     * @param  Domain  $domain
     * @return list<class-string>
     */
    private function disabledBy(Domain $domain): array
    {
        $disabled = [];

        foreach ($this->reflectors->make($domain::class)->attributes(Registers::class) as $registers) {
            $disabled = [...$disabled, ...$registers->disables];
        }

        return $disabled;
    }

    /**
     * Every listed domain whose code is there, made by the container, checked for circles.
     *
     * @return list<Domain>
     */
    private function presentDomains(): array
    {
        $container = Container::getInstance();
        $present = array_values(array_filter($this->classes(), $this->isPresent(...)));
        $domains = array_map($container->make(?), $present);

        array_walk($domains, self::assertNotOptionalToItself(...));

        self::assertNoCircularRequirement($domains);

        return $domains;
    }

    /**
     * Whether the domain requires the other one, followed through.
     */
    private function requires(Domain $domain, Domain $required): bool
    {
        return in_array($required::class, $this->requiredClassesOf($domain, []), true);
    }

    /**
     * The class of every domain the domain requires, followed through the listed ones, beside those found already.
     *
     * @param  Domain  $domain
     * @param  list<string>  $found
     * @return list<string>
     */
    private function requiredClassesOf(Domain $domain, array $found): array
    {
        $classes = $found;

        foreach ($domain->dependencies()->required as $required) {
            if (in_array($required, $classes, true)) {
                continue;
            }

            $classes[] = $required;

            foreach ($this->listedWithClass($required) as $listed) {
                $classes = $this->requiredClassesOf($listed, $classes);
            }
        }

        return $classes;
    }

    /**
     * The listed domain of the class; none when it is not listed or its code is gone.
     *
     * @param  string  $class
     * @return Option<Domain>
     */
    private function listedWithClass(string $class): Option
    {
        $domain = array_find($this->listed(), static fn (Domain $listed): bool => $listed::class === $class);

        return Option::fromValue($domain);
    }

    /**
     * Whether the domain's code is there; a listed domain whose code is gone is written down in the log.
     */
    private function isPresent(string $class): bool
    {
        if ($this->facts->missingFrom($class)->isEmpty()) {
            return true;
        }

        $this->log->warning("The domain {$class} is listed but its code is gone; the journal starts without it.", [
            RecordSystemLogEntryData::COULD_NOT_WORK => true,
        ]);

        return false;
    }

    /**
     * The domains whose required domains are all among them, also after those without are left out.
     *
     * @param  list<Domain>  $domains
     * @return list<Domain>
     */
    private static function withEveryRequirementMet(array $domains): array
    {
        $remaining = self::withRequirementsMet($domains);

        if (count($remaining) === count($domains)) {
            return $remaining;
        }

        return self::withEveryRequirementMet($remaining);
    }

    /**
     * The domains whose required domains are all among them; one pass, so a domain left out can leave out another.
     *
     * @param  list<Domain>  $domains
     * @return list<Domain>
     */
    private static function withRequirementsMet(array $domains): array
    {
        $kept = [];

        foreach ($domains as $domain) {
            if (self::hasRequirementsAmong($domain, $domains)) {
                $kept[] = $domain;
            }
        }

        return $kept;
    }

    /**
     * Whether every domain the domain requires is among the domains kept so far.
     *
     * @param  Domain  $domain
     * @param  list<Domain>  $domains
     * @return bool
     */
    private static function hasRequirementsAmong(Domain $domain, array $domains): bool
    {
        $classes = array_map(static fn (Domain $kept): string => $kept::class, $domains);

        return array_diff($domain->dependencies()->required, $classes) === [];
    }

    /**
     * Refuses a domain that names itself as optional.
     *
     * @param  Domain  $domain
     *
     * @throws DependencyRefused
     */
    private static function assertNotOptionalToItself(Domain $domain): void
    {
        $namesItself = in_array($domain::class, $domain->dependencies()->optional, true);

        throw_if($namesItself, DependencyRefused::namesItself($domain::class));
    }

    /**
     * Refuses domains that name each other in a circle, required or optional, naming the domains of the circle in order.
     *
     * @param  list<Domain>  $domains
     */
    private static function assertNoCircularRequirement(array $domains): void
    {
        $requirementsByClass = [];

        foreach ($domains as $domain) {
            $dependencies = $domain->dependencies();

            $requirementsByClass[$domain::class] = [...$dependencies->required, ...$dependencies->optional];
        }

        foreach (array_keys($requirementsByClass) as $class) {
            self::followRequirements([$class], $requirementsByClass);
        }
    }

    /**
     * Follows every domain the path's last domain names, and refuses one that leads back into the path.
     *
     * @param  non-empty-list<string>  $path
     * @param  array<string, list<string>>  $requirementsByClass
     */
    private static function followRequirements(array $path, array $requirementsByClass): void
    {
        $last = $path[array_key_last($path)];
        $requirements = Option::fromArraysValue($requirementsByClass, $last)->getOrElse([]);

        foreach ($requirements as $required) {
            $location = array_search($required, $path, true);

            if ($location !== false) {
                $circle = array_slice($path, $location);

                throw CircularDomainRequirement::of([...$circle, $required]);
            }

            self::followRequirements([...$path, $required], $requirementsByClass);
        }
    }
}
