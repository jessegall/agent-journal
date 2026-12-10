<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Events;

use App\Deprecated\Sharing\Events\ShareEvent;
/**
 * A share preview was used once by its owner to grant what it showed.
 *
 * @deprecated
 */
final readonly class SharePreviewConsumed implements ShareEvent
{
    public function __construct(
        public string $previewId,
    ) {}
}
