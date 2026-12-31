<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * What a run notes of a screen it did not show.
 */
final readonly class ScreenNotShownResult
{
    /**
     * @param  string  $reason
     * @param  int  $tookMs
     * @param  list<string>  $circle  the ids that lead back to each other
     */
    public function __construct(
        public string $reason,
        public int $tookMs,
        public array $circle = [],
    ) {}
}
