<?php

declare(strict_types=1);

namespace App\Deprecated\Domains;

use App\Deprecated\Domains\Bootstrappers\DraftBuildersBootstrapper;
use App\Deprecated\Domains\Bootstrappers\MigrationsBootstrapper;
use App\Deprecated\Domains\Bootstrappers\MorphAliasesBootstrapper;
use App\Deprecated\Domains\Contracts\DomainBootstrapper;
use App\Deprecated\Domains\Support\McpToolDiscovery;
use App\Deprecated\Http\Navigation\Contracts\DraftBuilderProvider;
use App\Deprecated\Mcp\Tools\JournalTool;
use App\Engine\Reflection\Reflector;
use App\Deprecated\Support\SearchSource;

/**
 * One domain of the application: what it owns, the domains it may use, and the steps its boot runs. Every domain loads
 * its migrations; each trait it uses adds the steps of its capability, found the Laravel way by a method named
 * bootstrappers<TraitName>; the domain adds its own one-off steps in bootstrappers().
 *
 * @deprecated
 */
abstract class Domain
{
    /**
     * The sentence that says what the domain does, shown where domains are listed.
     */
    abstract public function description(): string;

    /**
     * The steps this domain adds itself, after the ones its traits bring; none unless it overrides this.
     *
     * @return list<class-string<DomainBootstrapper>>
     */
    public function bootstrappers(): array
    {
        return [];
    }

    /**
     * @return list<class-string<Domain>>
     */
    abstract public function requires(): array;

    /**
     * The domains this domain uses when they are installed and on; it boots and works without them. Only a handler or
     * listener marked #[DependsOn] names one of them.
     *
     * @return list<class-string<Domain>>
     */
    public function optionalRequires(): array
    {
        return [];
    }

    /**
     * The sources this domain offers to search, each with a local key the registry qualifies with the domain name;
     * none unless it overrides this.
     *
     * @return list<SearchSource>
     */
    public function searchSources(): array
    {
        return [];
    }

    /**
     * @return list<class-string<JournalTool>>
     */
    public function mcpTools(): array
    {
        return McpToolDiscovery::classesIn($this->mcpRoot('Tools'));
    }

    /**
     * The folder this package's MCP classes of one role, Tools or Resources, are read from.
     */
    protected function mcpRoot(string $role): string
    {
        $domainFile = Reflector::of($this)->fileName()->getOrElse('');

        return McpToolDiscovery::rootOf(dirname($domainFile), $role);
    }

    /**
     * Every step the domain's boot runs, in order: its migrations, its traits' steps, then its own.
     *
     * @return list<class-string<DomainBootstrapper>>
     */
    final public function bootSteps(): array
    {
        $fromTraits = $this->traitBootstrappers();

        $drafts = $this instanceof DraftBuilderProvider ? [DraftBuildersBootstrapper::class] : [];

        $bootstrappers = array_unique([
            MigrationsBootstrapper::class,
            MorphAliasesBootstrapper::class,
            ...$fromTraits,
            ...$drafts,
            ...$this->bootstrappers(),
        ]);

        return array_values($bootstrappers);
    }

    /** @return list<class-string<DomainBootstrapper>> */
    private function traitBootstrappers(): array
    {
        $traits = class_uses_recursive(static::class);
        $fromTraits = [];

        foreach ($traits as $trait) {
            $method = 'bootstrappers'.class_basename($trait);

            if (Reflector::of($this)->hasMethod($method)) {
                array_push($fromTraits, ...$this->{$method}());
            }
        }

        return $fromTraits;
    }
}
