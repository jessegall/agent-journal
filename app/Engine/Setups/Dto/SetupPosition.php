<?php

declare(strict_types=1);

namespace App\Engine\Setups\Dto;

use App\Engine\Options\Option;

/**
 * Where a page stands in a setup: the setup and the number of its stage, from 1.
 */
final readonly class SetupPosition
{
    public function __construct(
        public Setup $setup,
        public int $stage,
    ) {}

    /**
     * The address of the stage before this one; none on the first.
     *
     * @return Option<string>
     */
    public function backHref(): Option
    {
        return $this->setup->hrefBefore($this->stage);
    }

    /**
     * The address of the stage after this one, or the setup's last page.
     */
    public function nextHref(): string
    {
        return $this->setup->hrefAfter($this->stage);
    }
}
