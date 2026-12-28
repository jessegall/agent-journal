<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

use Domain\Plugins\Enums\ReviewStatus;

/**
 * A review of a check started or ended.
 */
final readonly class PluginReviewChanged implements PluginRunEvent
{
    public function __construct(
        public string $pluginId,
        public string $runId,
        public string $reviewId,
        public ReviewStatus $state,
    ) {}
}
