<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Http\Pages\Exceptions\ActionMarkConflict;
use Illuminate\Contracts\Container\Container;
use Laravel\Mcp\Server\Tool;
use PhpOption\Option;

/**
 * The journal's tools, read once: each tool class by its name, in the engine's order and then each enabled domain's,
 * with the owner that declares it.
 */
final class ToolIndex
{
    /**
     * Who declares the engine's own tools.
     */
    public const string ENGINE = 'engine';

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
     * Every tool class, the engine's first and then each domain's in its own order.
     *
     * @return list<class-string<Tool>>
     */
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
     * The tool class an agent calls by the name; none for a name the journal does not know.
     *
     * @param  string  $name
     * @return Option<class-string<Tool>>
     */
    public function classNamed(string $name): Option
    {
        return Option::fromArraysValue($this->named, $name);
    }

    /**
     * Who declares the tool class: the engine, or the class of its domain.
     */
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
                throw ActionMarkConflict::twoTools($name, $taken, $class);
            }

            $this->named[$name] = $class;

            $this->owners[$class] = $owner;
        }
    }
}
