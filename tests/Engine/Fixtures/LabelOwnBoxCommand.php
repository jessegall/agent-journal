<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;

/**
 * Puts a label on a box, held only against who changes that same box.
 *
 * @extends Command<BoxResource>
 */
#[ChangesOwnRows]
final readonly class LabelOwnBoxCommand extends Command
{
    public function __construct(
        #[Target(Box::class)]
        public string $boxId,
        public LabelBoxData $data,
    ) {}
}
