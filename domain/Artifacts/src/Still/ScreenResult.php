<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * What a run notes of a screen it made, written beside its file.
 */
final readonly class ScreenResult
{
    /**
     * @param  int  $length
     * @param  string  $digest
     * @param  list<LeftOutNote>  $leftOut
     * @param  int  $more
     * @param  int  $tookMs
     */
    public function __construct(
        public int $length,
        public string $digest,
        public array $leftOut,
        public int $more,
        public int $tookMs,
    ) {}
}
