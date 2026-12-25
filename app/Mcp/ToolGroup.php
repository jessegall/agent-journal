<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Domains\Concerns\ComparesInstances;
use App\Engine\Domains\Contracts\InstanceComparator;
use App\Engine\Options\Option;
use Laravel\Mcp\Server\Tool;
use Override;

/**
 * The tools that belong together: those of one domain, of the journal itself or of one plugin, in the order of their
 * names.
 */
final readonly class ToolGroup implements InstanceComparator
{
    use ComparesInstances;

    /**
     * @param  string  $key  what it is called in an address, such as automation
     * @param  string  $title
     * @param  non-empty-list<Tool>  $tools
     */
    private function __construct(public string $key, public string $title, public array $tools) {}

    /**
     * The tools under one name, put in the order of their names.
     *
     * @param  string  $key
     * @param  string  $title
     * @param  non-empty-list<Tool>  $tools
     * @return self
     */
    public static function of(string $key, string $title, array $tools): self
    {
        $sorted = $tools;

        usort($sorted, static fn (Tool $first, Tool $second): int => $first->name() <=> $second->name());

        return new self($key, $title, $sorted);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function equals(InstanceComparator $other): bool
    {
        return $other instanceof self && $this->key === $other->key;
    }

    /**
     * The tool of the group with the name; none for a name it does not have.
     *
     * @param  string  $name
     * @return Option<Tool>
     */
    public function toolNamed(string $name): Option
    {
        return Option::fromValue(array_find($this->tools, static fn (Tool $tool): bool => $tool->name() === $name));
    }
}
