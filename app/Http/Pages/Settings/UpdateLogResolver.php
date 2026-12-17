<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Updates\UpdateFolder;
use App\Http\Pages\Contracts\PageResolver;
use Override;

/**
 * The last lines of what the last update printed, as the host updater kept them.
 *
 * @implements PageResolver<string>
 */
final readonly class UpdateLogResolver implements PageResolver
{
    /**
     * How many of the last update's lines the dialog shows.
     */
    private const int LOG_LINES = 200;

    public function __construct(private UpdateFolder $folder) {}

    /**
     * The last lines of the log; empty when the updater kept none.
     */
    #[Override]
    public function resolve(): string
    {
        return $this->folder->lastLog()->map(self::lastLinesOf(...))->getOrElse('');
    }

    /**
     * The last lines of what an update printed.
     */
    private static function lastLinesOf(string $log): string
    {
        $lines = explode(PHP_EOL, rtrim($log));

        return implode(PHP_EOL, array_slice($lines, -self::LOG_LINES));
    }
}
