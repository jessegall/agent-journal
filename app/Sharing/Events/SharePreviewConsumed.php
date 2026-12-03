<?php

declare(strict_types=1);

namespace App\Sharing\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A share preview was used once by its owner to grant what it showed.
 */
final readonly class SharePreviewConsumed implements ShareEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $previewId,
    ) {}
}
