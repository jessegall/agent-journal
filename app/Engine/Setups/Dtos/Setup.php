<?php

declare(strict_types=1);

namespace App\Engine\Setups\Dtos;

/**
 * A setup the journal offers: its key, its title and the route of each of its stages, in order.
 */
final readonly class Setup
{
    /**
     * @param  list<string>  $stageRoutes
     */
    public function __construct(
        public string $key,
        public string $title,
        public array $stageRoutes,
    ) {}

    /**
     * How many stages the setup has.
     */
    public function stageCount(): int
    {
        return count($this->stageRoutes);
    }

    /**
     * The address of a stage; the last stage for a stage past the end.
     */
    public function hrefOf(int $stage): string
    {
        $index = min($stage, $this->stageCount()) - 1;

        return route($this->stageRoutes[max($index, 0)]);
    }
}
