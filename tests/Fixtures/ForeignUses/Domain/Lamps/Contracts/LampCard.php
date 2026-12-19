<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignUses\Domain\Lamps\Contracts;

use Tests\Fixtures\ForeignUses\Domain\Lamps\Enums\LampCardStatus;

/**
 * A card other domains fill in, with the status it shows.
 */
interface LampCard
{
    /**
     * The status the card shows.
     */
    public function status(): LampCardStatus;
}
