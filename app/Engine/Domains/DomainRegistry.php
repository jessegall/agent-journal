<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Contracts\Domain;
use Illuminate\Container\Container;

/**
 * The domains built on the engine, as bootstrap/engine-domains.php lists them by hand.
 */
final readonly class DomainRegistry
{
    /**
     * @param  list<class-string<Domain>>  $classes
     */
    public function __construct(private array $classes) {}

    /**
     * The registry of the domains the bootstrap file lists.
     */
    public static function fromBootstrap(string $basePath): self
    {
        /**
         * @var list<class-string<Domain>> $classes
         */
        $classes = require $basePath.'/bootstrap/engine-domains.php';

        return new self($classes);
    }

    /**
     * Each domain, made by the container.
     *
     * @return list<Domain>
     */
    public function domains(): array
    {
        $container = Container::getInstance();

        return array_map(static fn (string $class) => $container->make($class), $this->classes);
    }
}
