<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use Illuminate\Support\Str;

/**
 * The folder that names a domain, read from its class name: <Name> for Domain\<Name>\..., Core/<Name> for a core
 * domain's Domain\Core\<Name>\... and <Extension>/<Name> for <root><Name>\... of an extension of several domains, whose
 * root ExtensionRoot reads.
 */
final class DomainFolder
{
    /**
     * The namespace every domain stands in.
     */
    private const string DOMAIN_NAMESPACE = 'Domain\\';

    /**
     * The namespace segment that puts a domain under domain/Core.
     */
    private const string CORE = 'Core';

    /**
     * The folder of the domain the class belongs to: relative to domain/, or the extension and the domain in it.
     */
    public static function of(string $class): string
    {
        foreach (self::rootOfDomainClass($class) as $root) {
            return $root->name.'/'.$root->domainOf($class);
        }

        $segments = explode('\\', $class);

        if ($segments[1] === self::CORE) {
            return self::CORE.'/'.$segments[2];
        }

        return $segments[1];
    }

    /**
     * Whether the domain is a core domain, which the journal cannot run without: it is always on, and nothing switches it
     * off.
     */
    public static function isCore(Domain $domain): bool
    {
        return str_starts_with($domain::class, self::DOMAIN_NAMESPACE.self::CORE.'\\');
    }

    /**
     * The folder of the domain the class belongs to; none for a class of no domain.
     *
     * @param  string  $class
     * @return Option<string>
     */
    public static function find(string $class): Option
    {
        $isDomainClass = str_starts_with($class, self::DOMAIN_NAMESPACE) || self::isOfExtension($class);

        return Option::when($isDomainClass, static fn (): string => self::of($class));
    }

    /**
     * The name of the domain the class belongs to: <Name> for Domain\<Name>\... and Domain\Core\<Name>\..., and the two
     * names together for a domain of an extension, so it clashes with none of the journal.
     */
    public static function nameOf(string $class): string
    {
        foreach (self::rootOfDomainClass($class) as $root) {
            return self::nameIn($root, $class);
        }

        return basename(self::of($class));
    }

    /**
     * The name of a domain under a known extension root.
     */
    public static function nameIn(ExtensionRoot $root, string $class): string
    {
        return $root->name.$root->domainOf($class);
    }

    /**
     * Whether the domain comes from a package, so it stands outside the journal's own domain folder.
     */
    public static function isPackage(Domain $domain): bool
    {
        return ! str_starts_with(self::pathOf($domain), base_path('domain').'/');
    }

    /**
     * The path of the domain's folder on the disk, which holds its code, pages, texts and instructions.
     */
    public static function pathOf(Domain $domain): string
    {
        return dirname(Reflector::of($domain)->fileName()->get(), 2);
    }

    /**
     * The path of the folder of the domain the class belongs to, also that of a package; none for a class of no domain.
     *
     * @param  class-string  $class
     * @return Option<string>
     */
    public static function findPath(string $class): Option
    {
        return self::find($class)
            ->flatMap(static fn (): Option => Reflector::of($class)->fileName())
            ->map(static fn (string $file): string => Str::beforeLast($file, '/src/'));
    }

    /**
     * The name of the extension the class belongs to, which is that of its domain when the extension has only one.
     */
    public static function extensionNameOf(string $class): string
    {
        foreach (self::rootOfDomainClass($class) as $root) {
            return $root->name;
        }

        return self::nameOf($class);
    }

    /**
     * Whether a domain class as it is listed, loaded or not, is of an extension of several: every other stands in Domain\.
     */
    public static function isListedOfExtension(string $class): bool
    {
        return ! str_starts_with($class, self::DOMAIN_NAMESPACE);
    }

    /**
     * The name of a domain class as it is listed, loaded or not.
     */
    public static function listedNameOf(string $class): string
    {
        if (! self::isListedOfExtension($class)) {
            return self::nameOf($class);
        }

        $root = ExtensionRoot::ofDomainClass($class);

        return $root->name.$root->domainOf($class);
    }

    /**
     * Whether the class or namespace stands in an extension of several domains.
     */
    public static function isInExtension(string $class): bool
    {
        return ExtensionRoot::find($class)->isDefined();
    }

    /**
     * Whether the class stands in a domain of an extension of several domains.
     */
    public static function isOfExtension(string $class): bool
    {
        return self::rootOfDomainClass($class)->isDefined();
    }

    /**
     * The root of a class that stands in a domain of an extension of several, so neither in nor beside its root.
     *
     * @param  string  $class
     * @return Option<ExtensionRoot>
     */
    private static function rootOfDomainClass(string $class): Option
    {
        return ExtensionRoot::find($class)
            ->filter(static fn (ExtensionRoot $root): bool => count($root->partsBelow($class)) > 1);
    }
}
