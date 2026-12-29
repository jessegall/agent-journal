<?php

declare(strict_types=1);

namespace App\Engine\Setups\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * A setup of the journal: its key, its title, its stages in order and the page after the last one. An optional setup can
 * be skipped, and gone through again.
 */
final readonly class Setup
{
    /**
     * The route that completes a setup of an extension.
     */
    private const string EXTENSION_END_ROUTE = 'setups.done';

    /**
     * @param  string  $key
     * @param  string  $title
     * @param  list<SetupStage>  $stages
     * @param  string  $endRoute
     * @param  bool  $isOptional
     * @param  array<string, string>  $endParameters  what the address of the last page holds
     */
    public function __construct(
        public string $key,
        public string $title,
        public array $stages,
        public string $endRoute,
        public bool $isOptional,
        public array $endParameters = [],
    ) {}

    /**
     * The setup of an extension, which can be skipped and ends on the page of the extension.
     *
     * @param  string  $key  the name of the package after its slash
     * @param  string  $title
     * @param  list<SetupStage>  $stages
     * @return self
     */
    public static function ofExtension(string $key, string $title, array $stages): self
    {
        return new self(
            $key,
            $title,
            $stages,
            self::EXTENSION_END_ROUTE,
            true,
            ['setup' => $key],
        );
    }

    /**
     * The same setup with these stages.
     *
     * @param  list<SetupStage>  $stages
     * @return self
     */
    public function withStages(array $stages): self
    {
        return clone ($this, ['stages' => $stages]);
    }

    /**
     * The same setup, as one that can be skipped.
     */
    public function asOptional(): self
    {
        return clone ($this, ['isOptional' => true]);
    }

    /**
     * How many stages the setup has.
     */
    public function stageCount(): int
    {
        return count($this->stages);
    }

    /**
     * The address of a stage; the last stage for a stage past the end.
     */
    public function hrefOf(int $stage): string
    {
        $index = min($stage, $this->stageCount()) - 1;

        return route($this->stages[max($index, 0)]->startRoute);
    }

    /**
     * The address after a stage: the next stage, or the setup's last page after the last one.
     */
    public function hrefAfter(int $stage): string
    {
        $isLast = $stage >= $this->stageCount();

        if ($isLast) {
            return route($this->endRoute, $this->endParameters);
        }

        return $this->hrefOf($stage + 1);
    }

    /**
     * The address of the stage before; none before the first.
     *
     * @param  int  $stage
     * @return Option<string>
     */
    public function hrefBefore(int $stage): Option
    {
        if ($stage <= 1) {
            return None::create();
        }

        return new Some($this->hrefOf($stage - 1));
    }

    /**
     * The number of the stage the page at the route belongs to, from 1; none for a page outside the stages.
     *
     * @param  string  $route
     * @return Option<int>
     */
    public function stageOf(string $route): Option
    {
        $index = array_find_key($this->stages, static fn (SetupStage $stage): bool => $stage->hasPage($route));

        return Option::fromValue($index)->map(static fn (int $found): int => $found + 1);
    }
}
