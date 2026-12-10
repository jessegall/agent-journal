<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Dtos\Support;

use App\Deprecated\Http\Pages\PageObject;
use App\Deprecated\Setups\Exceptions\SetupRefused;

/**
 * One step of a setup: the page it shows, where each of its choices leads and the stage of the setup it belongs to, if
 * any; the last step is finished, not left.
 *
 * @deprecated
 */
final readonly class SetupStep
{
    /**
     * @param  class-string<PageObject>  $page
     * @param  array<string, string>  $choices  each choice the page offers, by name, and the key of the step it leads to
     * @param  array<string, string>  $outcomes  each outcome of what the step waits on, by name, and the step it leads to
     * @param  int|null  $stage  the stage the step belongs to, counted from one; steps that are ways to one end share it
     */
    public function __construct(
        public string $key,
        public string $page,
        public array $choices,
        public array $outcomes,
        public bool $isLast,
        public int|null $stage = null,
    ) {}

    /**
     * A step the owner moves on from through its choices.
     *
     * @param  class-string<PageObject>  $page
     * @param  array<string, string>  $choices
     */
    public static function page(string $key, string $page, array $choices): self
    {
        return new self($key, $page, $choices, [], false);
    }

    /**
     * A step that waits on a request it starts, and moves on by the request's outcome, or back through its choices.
     *
     * @param  class-string<PageObject>  $page
     * @param  array<string, string>  $choices
     * @param  array<string, string>  $outcomes
     */
    public static function waiting(string $key, string $page, array $choices, array $outcomes): self
    {
        return new self($key, $page, $choices, $outcomes, false);
    }

    /**
     * The step the setup is finished from.
     *
     * @param  class-string<PageObject>  $page
     */
    public static function last(string $key, string $page): self
    {
        return new self($key, $page, [], [], true);
    }

    /**
     * The same step, counted in the given stage of the setup.
     */
    public function atStage(int $stage): self
    {
        return clone ($this, ['stage' => $stage]);
    }

    /**
     * The key of the step the outcome of what the step waits on leads to.
     *
     * @throws SetupRefused when the step has no such outcome
     */
    public function destinationAfter(string $outcome): string
    {
        return $this->outcomes[$outcome] ?? throw SetupRefused::unknownOutcome($outcome);
    }

    /**
     * The key of the step the choice leads to.
     *
     * @throws SetupRefused when the step offers no such choice
     */
    public function destinationOf(string $choice): string
    {
        return $this->choices[$choice] ?? throw SetupRefused::unknownChoice($choice);
    }
}
