<?php

declare(strict_types=1);

namespace Domain\Plugins\Dashboards;

/**
 * Where a value stands in the JSON of a dashboard, for a refusal its author can find.
 */
final readonly class DashboardPosition
{
    /**
     * @param  list<string>  $pages  the keys of every page, which a value may open
     * @param  array<string, list<string>>  $tools  the fields of each tool of the plugin by its id, which a button may run
     * @param  string  $block  the type of the block it stands in, or that it is outside every block
     * @param  list<int|string>  $steps  the fields and numbers that lead to it
     */
    private function __construct(
        public array $pages,
        public array $tools,
        public string $block = 'dashboard',
        private array $steps = [],
    ) {}

    /**
     * The dashboard itself.
     *
     * @param  list<string>  $pages
     * @param  array<string, list<string>>  $tools
     * @return self
     */
    public static function start(array $pages, array $tools): self
    {
        return new self($pages, $tools);
    }

    /**
     * One step deeper: a field, or the number of an entry in a list.
     */
    public function at(int|string $step): self
    {
        return new self($this->pages, $this->tools, $this->block, [...$this->steps, $step]);
    }

    /**
     * The same position, in a block of this type.
     */
    public function inBlock(string $type): self
    {
        return new self($this->pages, $this->tools, $type, $this->steps);
    }

    /**
     * The fields and numbers that lead to it, such as pages.overview.blocks.2.items.0.value.
     */
    public function path(): string
    {
        return implode('.', $this->steps);
    }
}
