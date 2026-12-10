<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Services\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A service's last log lines, at most the line limit; no text when the journal holds no log for it.
 *
 * @deprecated
 */
#[TypeScript]
final class ServiceLogData extends Data
{
    /**
     * The most lines a service log shows.
     */
    public const int LINE_LIMIT = 1000;

    public function __construct(
        public readonly string|null $text,
        public readonly int $lineLimit,
    ) {}

    /**
     * The log's last lines, or none when the service has no readable log.
     */
    public static function ofText(string|null $text = null): self
    {
        return self::from(['text' => $text, 'lineLimit' => self::LINE_LIMIT]);
    }
}
