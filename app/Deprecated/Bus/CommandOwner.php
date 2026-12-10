<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Domains\Domain;

/**
 * One owner of commands as the registry reads it: its name, its commands, the middleware it adds and the owners it
 * requires; an owner that requires another may use any class of it. The domain foundation builds one per domain; Core is one more.
 *
 * @deprecated
 */
final readonly class CommandOwner
{
    /**
     * The owner name of Core's own commands.
     */
    public const string CORE = 'Core';

    /**
     * @param  string  $namespace  the owner's namespace, whose Commands and Middleware folders hold
     *                             its parts
     * @param  string  $domainClass  the owner's Domain class, or CORE, as a middleware scope names it
     * @param  list<class-string>  $commands
     * @param  list<MiddlewareDeclaration>  $middleware
     * @param  list<string>  $requires  the names of the owners it requires
     */
    public function __construct(
        public string $name,
        public string $namespace,
        public string $domainClass,
        public array $commands,
        public array $middleware,
        public array $requires,
    ) {}

    /**
     * Whether the class is one of the owner's own, under its namespace.
     */
    public function owns(string $class): bool
    {
        return str_starts_with($class, $this->namespace.'\\');
    }

    /**
     * Whether a class sits in this owner's folder of that kind, such as its Commands or Middleware folder.
     */
    public function holdsIn(string $folder, string $class): bool
    {
        if (! $this->ownsClass($class)) {
            return false;
        }

        $relativeStart = strlen($this->namespace) + 1;
        $relativeClass = substr($class, $relativeStart);
        $inside = explode('\\', $relativeClass);
        $folders = array_slice($inside, 0, -1);

        return in_array($folder, $folders, true);
    }

    /**
     * Whether this owner may use the named owner's classes: Core is required by every owner without declaring it.
     */
    public function requiresOwner(string $name): bool
    {
        return $name === self::CORE || in_array($name, $this->requires, true);
    }

    private function ownsClass(string $class): bool
    {
        return str_starts_with($class, "{$this->namespace}\\");
    }
}
