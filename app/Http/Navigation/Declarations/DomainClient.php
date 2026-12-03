<?php

declare(strict_types=1);

namespace App\Http\Navigation\Declarations;

use App\Http\Navigation\Contracts\LoaderProvider;
use App\Http\Navigation\Contracts\MenuProvider;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Contracts\SidebarGroupProvider;
use App\Http\Navigation\Exceptions\ClientKeyInvalid;
use App\Http\Navigation\Exceptions\ClientResolverInvalid;
use App\Records\Contracts\TypeProvider;
use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\Reflector;
use Illuminate\Support\Str;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Resource;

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
     * @param  list<Loader>  $loaders  the loaders no page guards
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
        public array $loaders,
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
     * SidebarGroupProvider, MenuProvider, TypeProvider and LoaderProvider, given its name,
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
            loaders: $domain instanceof LoaderProvider ? $domain->loaders() : [],
        );
    }

    /**
     * @param  list<NavigationItem>  $navigation
     * @param  list<SidebarGroup>  $sidebarGroups
     * @param  list<Menu>  $menus
     * @param  list<MenuItem>  $menuItems
     * @param  list<class-string>  $types
     * @param  list<Loader>  $loaders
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
        array $loaders = [],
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
            loaders: $loaders,
        );
    }

    /**
     * The key prefixed with the domain's key, such as plans.inspector for inspector in Plans.
     */
    public function fullKey(string $type, string $key): string
    {
        if (preg_match('/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/', $key) !== 1) {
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
     * The Data a loader reader takes and answers, refused unless it is an invokable class of the declaring owner taking
     * exactly one Data and returning a Data, both types this owner generates, so the generated imports resolve.
     *
     * @param  class-string  $reader
     */
    public function typesOfLoader(string $declaration, string $reader): LoaderTypes
    {
        $reflected = Reflector::of($reader);

        if (! $this->owns($reader) || ! $reflected->hasMethod('__invoke')) {
            throw ClientResolverInvalid::loaderNotOwned($declaration, $reader);
        }

        $invoke = $reflected->method('__invoke');
        $input = $this->input($invoke);

        $answer = $invoke->returnType()
            ->filter(fn (DeclaredType $type) => $type->namesClass() && ! $type->allowsNull)
            ->map(fn (DeclaredType $type) => $type->name())
            ->getOrElse('');

        $inputClass = $this->inputClassOf($declaration, $reader, $input);
        $answerClass = $this->answerClassOf($declaration, $reader, $answer);

        return new LoaderTypes($inputClass, $answerClass);
    }

    /**
     * The loader's input class: it comes in from the page, so a Dto or a Data fits.
     *
     * @return class-string<Data|Dto>
     */
    private function inputClassOf(string $declaration, string $reader, string $class): string
    {
        $reflection = Reflector::factory();

        if (! $reflection->isSubclassOf($class, Data::class) && ! $reflection->isSubclassOf($class, Dto::class)) {
            throw ClientResolverInvalid::loaderShape($declaration, $reader);
        }

        $this->assertOwned($declaration, $class);

        return $class;
    }

    /**
     * The loader's answer class: it goes out to the page, so it must transform, a Data or a Resource.
     *
     * @return class-string<Data|resource>
     */
    private function answerClassOf(string $declaration, string $reader, string $class): string
    {
        $reflection = Reflector::factory();

        if (! $reflection->isSubclassOf($class, Data::class) && ! $reflection->isSubclassOf($class, Resource::class)) {
            throw ClientResolverInvalid::loaderShape($declaration, $reader);
        }

        $this->assertOwned($declaration, $class);

        return $class;
    }

    private function assertOwned(string $declaration, string $class): void
    {
        if (! $this->ownsType($class)) {
            throw ClientResolverInvalid::loaderTypeNotOwned($declaration, $class, $this->name);
        }
    }

    /**
     * Whether a class's generated type is this owner's, as the type owners read it: one its types list names, or, for
     * a domain, one in its namespace.
     */
    private function ownsType(string $className): bool
    {
        return in_array($className, $this->types, true)
            || ($this->namespace !== self::CORE_NAMESPACE && $this->owns($className));
    }

    /**
     * Whether the class is in this owner's namespace: App for Core's page owners, laid out by role, or the
     * package's own.
     */
    public function owns(string $className): bool
    {
        return str_starts_with($className, $this->namespace.'\\');
    }

    private function input(ReflectedMethod $invoke): string
    {
        if (count($invoke->parameters()) !== 1) {
            return '';
        }

        return $invoke->firstParameterClass()->getOrElse('');
    }
}
