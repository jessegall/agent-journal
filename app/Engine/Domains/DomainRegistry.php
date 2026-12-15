<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Exceptions\CircularDomainRequirement;
use App\Engine\Domains\Exceptions\DependencyRefused;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\Reflector;
use Closure;
use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use PhpOption\Option;
use Psr\Log\LoggerInterface;

/**
 * The domains the journal runs: every core domain under domain/Core, always, then the domains config/journal.php
 * enables by their class.
 */
final class DomainRegistry
{
    /**
     * The domains that run, worked out once.
     *
     * @var list<Domain>|null
     */
    private array|null $domains = null;

    /**
     * Whether each class asked for can be used, by its name.
     *
     * @var array<string, bool>
     */
    private array $loaded = [];

    /**
     * @param  list<class-string<Domain>>  $classes  the enabled domains outside core
     * @param  Filesystem  $files
     * @param  string  $coreFolder
     * @param  ReflectorFactory  $reflectors
     * @param  LoggerInterface  $log  where a listed domain whose code is gone is written down
     */
    public function __construct(
        private readonly array $classes,
        private readonly Filesystem $files,
        private readonly string $coreFolder,
        private readonly ReflectorFactory $reflectors,
        private readonly LoggerInterface $log,
    ) {}

    /**
     * Each enabled domain whose required domains are enabled too, made by the container. A domain that requires a
     * missing domain is left out, and so is every domain that requires that one; a listed domain whose code is gone is
     * left out with a line in the log; domains that name each other in a circle are refused.
     *
     * @return list<Domain>
     */
    public function domains(): array
    {
        return $this->domains ??= $this->enabledDomains();
    }

    /**
     * The domains that run and offer what the contract names, in the order they start.
     *
     * @template TContract of object
     *
     * @param  class-string<TContract>  $contract
     * @return list<Domain&TContract>
     */
    public function providing(string $contract): array
    {
        $providers = [];

        foreach ($this->domains() as $domain) {
            if ($this->reflectors->is($domain, $contract)) {
                /**
                 * @var Domain&TContract $domain
                 */
                $providers[] = $domain;
            }
        }

        return $providers;
    }

    /**
     * The classes every domain that offers the contract gives, without those that need a domain that is off.
     *
     * @template TContract of object
     * @template TClass of object
     *
     * @param  class-string<TContract>  $contract
     * @param  Closure(TContract): array<array-key, class-string<TClass>>  $classesOf
     * @return list<class-string<TClass>>
     */
    public function classesOf(string $contract, Closure $classesOf): array
    {
        $loaded = [];

        foreach ($this->providing($contract) as $domain) {
            foreach ($classesOf($domain) as $class) {
                if ($this->loads($class)) {
                    $loaded[] = $class;
                }
            }
        }

        return $loaded;
    }

    /**
     * Whether every domain the class needs beside those its own domain requires runs. A class that does not load while none of those
     * domains is off counts as used, so the fault shows where it is used.
     */
    public function loads(string $class): bool
    {
        return $this->loaded[$class] ??= $this->canLoad($class);
    }

    /**
     * The class of every domain the journal runs: the core domains, then the enabled ones.
     *
     * @return list<string>
     */
    public function classes(): array
    {
        return [
            ...$this->coreClasses(),
            ...$this->classes,
        ];
    }

    /**
     * Whether the class can be used now, worked out anew.
     */
    private function canLoad(string $class): bool
    {
        if (Reflector::exists($class)) {
            return $this->hasOptionalDomainsOf($class);
        }

        return ! $this->isOwnedBesideMissingDomain($class);
    }

    /**
     * Whether the domain is one of those that run.
     */
    private function runs(string $domain): bool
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
        foreach ($this->reflectors->make($class)->attributes(RequiresOptionalDomain::class) as $mark) {
            if (! $this->runs($mark->domain)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether the domain the class belongs to has something extra for a domain that is off.
     */
    private function isOwnedBesideMissingDomain(string $class): bool
    {
        foreach ($this->domains() as $domain) {
            $namespace = Str::beforeLast($domain::class, '\\');

            if (str_starts_with($class, "{$namespace}\\")) {
                return array_any($domain->dependencies()->optional, fn (string $optional): bool => ! $this->runs($optional));
            }
        }

        return false;
    }

    /**
     * The enabled domains whose requirements are met, made by the container.
     *
     * @return list<Domain>
     */
    private function enabledDomains(): array
    {
        $container = Container::getInstance();
        $present = array_values(array_filter($this->classes(), $this->isPresent(...)));
        $domains = array_map(static fn (string $class) => $container->make($class), $present);

        array_walk($domains, self::assertNotOptionalToItself(...));

        self::assertNoCircularRequirement($domains);

        do {
            $before = count($domains);
            $domains = self::withRequirementsMet($domains);
        } while (count($domains) < $before);

        return $domains;
    }

    /**
     * Whether the domain's code is there; a listed domain whose code is gone is written down in the log.
     */
    private function isPresent(string $class): bool
    {
        if (Reflector::exists($class)) {
            return true;
        }

        $this->log->warning("The domain {$class} is listed but its code is gone; the journal starts without it.");

        return false;
    }

    /**
     * The class of every core domain: Domain\Core\<Name>\<Name>Domain for each folder under domain/Core.
     *
     * @return list<string>
     */
    private function coreClasses(): array
    {
        $names = array_map(basename(...), $this->files->directories($this->coreFolder));

        return array_values(array_map(static fn (string $name): string => "Domain\\Core\\{$name}\\{$name}Domain", $names));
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

            $requirementsByClass[$domain::class] = [
                ...$dependencies->required,
                ...$dependencies->optional,
            ];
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
