<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * What a run notes of a screen it did not show.
 */
final readonly class ScreenNotShownResult
{
    public function __construct(
        public string $reason,
        public int $tookMs,
    ) {}
}
