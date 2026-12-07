<?php

declare(strict_types=1);

namespace App\Http\Navigation\Declarations;

use App\Http\Navigation\Contracts\MenuProvider;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Contracts\SidebarGroupProvider;
use App\Http\Navigation\Exceptions\ClientKeyInvalid;
use App\Http\Navigation\Exceptions\ClientResolverInvalid;
use App\Records\Contracts\TypeProvider;
use App\Support\Reflection\Reflector;
use Illuminate\Support\Str;

/**
 * One installed domain as the client sees it: the key its declarations are prefixed with, its namespace, its Vue root
 * and what it declares. A domain that declares nothing has empty lists.
 */
final readonly class DomainClient
{
    /**
     * The namespace of Core's page owners, which share it and so name their types in a list.
     */
    private const string CORE_NAMESPACE = 'App';

    /**
     * @param  list<NavigationItem>  $navigation
     * @param  list<SidebarGroup>  $sidebarGroups
     * @param  list<Menu>  $menus
     * @param  list<MenuItem>  $menuItems
     * @param  list<class-string>  $types
     */
    private function __construct(
        public string $name,
        public string $key,
        public string $namespace,
        public string $scriptFolder,
        public array $navigation,
        public array $sidebarGroups,
        public array $menus,
        public array $menuItems,
        public array $types,
    ) {}

    /**
     * Core's own owner of the types every page draws with, in the project's script folder.
     *
     * @param  list<class-string>  $types
     */
    public static function core(array $types): self
    {
        return self::declaring('Core', self::CORE_NAMESPACE, dirname(__DIR__, 4).'/resources/js', types: $types);
    }

    public static function ofCore(object $module, string $name, string $scriptFolder): self
    {
        return self::of($module, $name, self::CORE_NAMESPACE, dirname(__DIR__, 4).'/resources/js/'.$scriptFolder);
    }

    /**
     * Reads what a domain or module declares through NavigationProvider,
     * SidebarGroupProvider, MenuProvider and TypeProvider, given its name,
     * namespace and folder.
     */
    public static function of(object $domain, string $name, string $namespace, string $scriptFolder): self
    {
        return self::declaring(
            $name,
            $namespace,
            $scriptFolder,
            navigation: $domain instanceof NavigationProvider ? $domain->navigation() : [],
            sidebarGroups: $domain instanceof SidebarGroupProvider ? $domain->sidebarGroups() : [],
            menus: $domain instanceof MenuProvider ? $domain->menus() : [],
            menuItems: $domain instanceof MenuProvider ? $domain->menuItems() : [],
            types: $domain instanceof TypeProvider ? $domain->types() : [],
        );
    }

    /**
     * @param  list<NavigationItem>  $navigation
     * @param  list<SidebarGroup>  $sidebarGroups
     * @param  list<Menu>  $menus
     * @param  list<MenuItem>  $menuItems
     * @param  list<class-string>  $types
     */
    public static function declaring(
        string $name,
        string $namespace,
        string $scriptFolder,
        array $navigation = [],
        array $sidebarGroups = [],
        array $menus = [],
        array $menuItems = [],
        array $types = [],
    ): self {
        $kebab = Str::kebab($name);

        return new self(
            name: $name,
            key: $kebab,
            namespace: $namespace,
            scriptFolder: $scriptFolder,
            navigation: $navigation,
            sidebarGroups: $sidebarGroups,
            menus: $menus,
            menuItems: $menuItems,
            types: $types,
        );
    }

    /**
     * The key prefixed with the domain's key, such as plans.inspector for inspector in Plans.
     */
    public function fullKey(string $type, string $key): string
    {
        if ($this->hasValidDomainKey($key)) {
            throw ClientKeyInvalid::notLocal($this->name, $type, $key);
        }

        return "{$this->key}.{$key}";
    }

    /**
     * Checks the contract of a section resolver or another declared role.
     *
     * @param  class-string  $interface
     */
    public function assertImplements(string $declaration, string $className, string $interface): void
    {
        if (! Reflector::factory()->isSubclassOf($className, $interface)) {
            throw ClientResolverInvalid::notA($declaration, $className, $interface);
        }
    }

    /**
     * Whether the class is in this owner's namespace: App for Core's page owners, laid out by role, or the
     * package's own.
     */
    public function owns(string $className): bool
    {
        return str_starts_with($className, $this->namespace.'\\');
    }

    private function hasValidDomainKey(string $key): bool
    {
        return preg_match('/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/', $key) !== 1;
    }
}
