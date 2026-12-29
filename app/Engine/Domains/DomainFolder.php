<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use Illuminate\Support\Str;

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
        return str_starts_with(self::of($domain::class), self::CORE.'/');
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
}
