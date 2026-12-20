<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\EndNativeCheckout;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Projects\Commands\ProjectCommand;

/**
 * Ends the share a native child held for one of its runs once that run finished or was interrupted.
 *
 * @extends ProjectCommand<null>
 */
#[InternalCommand]
final readonly class EndNativeCheckoutCommand extends ProjectCommand
{
    public function __construct(
        public string $childActorId,
        public string $occurrence,
    ) {}
}
