<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Options\Option;
use App\Mcp\Exceptions\ToolNameConflict;
use Illuminate\Contracts\Container\Container;
use Laravel\Mcp\Server\Tool;
use Override;

/**
 * The journal's tools, read once: each tool class by its name, in the engine's order and then each enabled domain's,
 * with the owner that declares it.
 */
final class ToolIndex implements Contracts\ToolIndex
{
    /**
     * The owner of each tool class, in order.
     *
     * @var array<class-string<Tool>, string>
     */
    private array $owners = [];

    /**
     * Each tool class by the name an agent calls it.
     *
     * @var array<string, class-string<Tool>>
     */
    private array $named = [];

    /**
     * @param  list<class-string<Tool>>  $engineTools
     * @param  DomainRegistry  $domains
     * @param  Container  $container
     */
    public function __construct(array $engineTools, DomainRegistry $domains, private Container $container)
    {
        $this->add(self::ENGINE, $engineTools);

        foreach ($domains->providing(Domain::class) as $domain) {
            $tools = array_values(array_filter($domain->tools(), $domains->loads(...)));

            $this->add($domain::class, $tools);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function classes(): array
    {
        return array_keys($this->owners);
    }

    /**
     * The names of every tool, sorted.
     *
     * @return list<string>
     */
    public function names(): array
    {
        $names = array_keys($this->named);

        sort($names);

        return $names;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function classNamed(string $name): Option
    {
        return Option::fromArraysValue($this->named, $name);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ownerOf(string $class): string
    {
        return $this->owners[$class];
    }

    /**
     * Adds the owner's tools, each under the name an agent calls it.
     *
     * @param  string  $owner
     * @param  list<class-string<Tool>>  $tools
     */
    private function add(string $owner, array $tools): void
    {
        foreach ($tools as $class) {
            $name = $this->container->make($class)->name();
            $taken = $this->named[$name] ?? null;

            if ($taken !== null) {
                throw ToolNameConflict::twoTools($name, $taken, $class);
            }

            $this->named[$name] = $class;

            $this->owners[$class] = $owner;
        }
    }
}
