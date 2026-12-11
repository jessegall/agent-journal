<?php

declare(strict_types=1);

namespace App\Engine\Domains;

/**
 * The folder under domain/ that holds a domain's class: <Name> for Domain\<Name>\..., core/<Name> for a core domain's
 * Domain\Core\<Name>\....
 */
final class DomainFolder
{
    /**
     * The namespace segment that puts a domain under domain/core.
     */
    private const string CORE = 'Core';

    /**
     * The folder of the domain the class belongs to, relative to domain/.
     */
    public static function of(string $class): string
    {
        $segments = explode('\\', $class);
        $isCore = $segments[1] === self::CORE;

        return $isCore ? 'core/'.$segments[2] : $segments[1];
    }

    /**
     * The name of the domain the class belongs to: <Name> for Domain\<Name>\... and Domain\Core\<Name>\....
     */
    public static function nameOf(string $class): string
    {
        return basename(self::of($class));
    }
}
