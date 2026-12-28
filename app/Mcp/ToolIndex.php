<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Drivers\Contracts;
use App\Engine\Options\Option;
use App\Mcp\Contracts\ToolExtension;
use App\Mcp\Exceptions\ToolNameConflict;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Override;

/**
 * The journal's tools, each by the name its Name attribute gives, in the engine's order and then each enabled domain's,
 * with the owner that declares it.
 */
final class ToolIndex implements Contracts\ToolIndex
{
    /**
     * Each tool by its name, worked out once, as the domains stay the same while a program runs.
     *
     * @var array<string, JournalClass<Tool>>
     */
    private array $named;

    /**
     * The names of the tools marked with an attribute, by that attribute.
     *
     * @var array<class-string, list<string>>
     */
    private array $namesWith = [];

    public function __construct(private readonly Journal $journal) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function classes(): array
    {
        return array_column(array_values($this->named()), 'name');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function added(): array
    {
        $tools = [];

        foreach ($this->journal->extensions()->implementing(ToolExtension::class)->make() as $extension) {
            foreach ($extension->tools() as $tool) {
                $tools[$tool->name()] ??= $tool;
            }
        }

        return array_values(array_diff_key($tools, $this->named()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function names(): array
    {
        $names = array_keys($this->named());

        sort($names);

        return $names;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function namesWith(string $attribute): array
    {
        return $this->namesWith[$attribute] ??= $this->findNamesWith($attribute);
    }

    /**
     * The names of the tools marked with the attribute, looked up among all of them.
     *
     * @param  class-string  $attribute
     * @return list<string>
     */
    private function findNamesWith(string $attribute): array
    {
        $tools = $this->journal->tools()->withAttribute($attribute);

        return array_keys($tools->keyedBy(Name::class, 'value', ToolNameConflict::twoTools(...)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function classNamed(string $name): Option
    {
        return Option::fromArraysValue($this->named(), $name)
            ->map(static fn (JournalClass $tool): string => $tool->name);
    }

    /**
     * Each tool by the name an agent calls it; refused when two tools have one name.
     *
     * @return array<string, JournalClass<Tool>>
     */
    private function named(): array
    {
        return $this->named ??= $this->journal->tools()->keyedBy(Name::class, 'value', ToolNameConflict::twoTools(...));
    }
}
