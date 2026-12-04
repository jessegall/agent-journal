<?php

declare(strict_types=1);

namespace App\Setups\Dtos\Support;

use App\Http\Pages\PageObject;
use App\Setups\Exceptions\SetupRefused;

/**
 * One step of a setup: the page it shows and where each of its choices leads; the last step is finished, not left.
 */
final readonly class SetupStep
{
    /**
     * @param  class-string<PageObject>  $page
     * @param  array<string, string>  $choices  each choice the page offers, by name, and the key of the step it leads to
     */
    public function __construct(
        public string $key,
        public string $page,
        public array $choices,
        public bool $isLast,
    ) {}

    /**
     * A step the owner moves on from through its choices.
     *
     * @param  class-string<PageObject>  $page
     * @param  array<string, string>  $choices
     */
    public static function page(string $key, string $page, array $choices): self
    {
        return new self($key, $page, $choices, false);
    }

    /**
     * The step the setup is finished from.
     *
     * @param  class-string<PageObject>  $page
     */
    public static function last(string $key, string $page): self
    {
        return new self($key, $page, [], true);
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
