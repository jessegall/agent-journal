<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;

/**
 * Puts a label on a box.
 *
 * @extends Command<BoxResource>
 */
final readonly class LabelBoxCommand extends Command
{
    public function __construct(
        #[Target(Box::class)]
        public string $boxId,
        public LabelBoxData $data,
    ) {}
}
