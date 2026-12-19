<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignUses\Domain\Shades\Http;

use Override;
use Tests\Fixtures\ForeignUses\Domain\Lamps\Contracts\LampCard;
use Tests\Fixtures\ForeignUses\Domain\Lamps\Enums\LampCardStatus;

/**
 * The card of a shade, which gives the status the contract of lamps has for it.
 */
final readonly class ShadeLampCard implements LampCard
{
    #[Override]
    public function status(): LampCardStatus
    {
        return LampCardStatus::Open;
    }
}
