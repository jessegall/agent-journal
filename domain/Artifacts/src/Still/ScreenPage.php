<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * What a run makes of one screen.
 */
final readonly class ScreenPage
{
    /**
     * @param  list<string>  $files  the still file, or none when the screen is not shown
     * @param  string  $report  what is noted of the screen, as JSON
     */
    public function __construct(
        public array $files,
        public string $report,
    ) {}
}
