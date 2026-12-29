<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;

/**
 * Labels a box with the reference of a key sealed for it.
 *
 * @extends Command<BoxResource>
 */
final readonly class SealBoxLabelCommand extends Command
{
    public function __construct(
        #[Target(Box::class)]
        public string $boxId,
        public bool $isRefused = false,
    ) {}
}
