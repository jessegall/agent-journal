<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;

/**
 * The folder under domain/ that holds a domain's class: <Name> for Domain\<Name>\..., Core/<Name> for a core domain's
 * Domain\Core\<Name>\....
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
     * The folder of the domain the class belongs to, relative to domain/.
     */
    public static function of(string $class): string
    {
        $segments = explode('\\', $class);
        $isCore = $segments[1] === self::CORE;

        if ($isCore) {
            return 'Core/'.$segments[2];
        }

        return $segments[1];
    }

    /**
     * The folder of the domain the class belongs to; none for a class of no domain.
     *
     * @param  string  $class
     * @return Option<string>
     */
    public static function find(string $class): Option
    {
        return Option::when(str_starts_with($class, self::DOMAIN_NAMESPACE), static fn (): string => self::of($class));
    }

    /**
     * The name of the domain the class belongs to: <Name> for Domain\<Name>\... and Domain\Core\<Name>\....
     */
    public static function nameOf(string $class): string
    {
        return basename(self::of($class));
    }

    /**
     * The class that registers the domain the class belongs to.
     */
    public static function domainClassOf(string $class): string
    {
        $namespace = str_replace('/', '\\', self::of($class));
        $name = self::nameOf($class);

        return self::DOMAIN_NAMESPACE."{$namespace}\\{$name}Domain";
    }

    /**
     * The path of the domain's folder on the disk, which holds its code, pages, texts and instructions.
     */
    public static function pathOf(Domain $domain): string
    {
        return dirname(Reflector::of($domain)->fileName()->get(), 2);
    }
}
