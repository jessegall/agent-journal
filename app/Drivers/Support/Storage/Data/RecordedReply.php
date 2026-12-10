<?php

declare(strict_types=1);

namespace App\Drivers\Support\Storage\Data;

use App\Drivers\Concerns\ValidatesStoredVersion;
use App\Drivers\Hooks\Enums\ReplyType;
use Spatie\LaravelData\Data;

/**
 * The final answer of one hook call as it is kept for a retry: its type and the exact reply the driver received.
 *
 * @deprecated
 */
final class RecordedReply extends Data
{
    use ValidatesStoredVersion;

    public const int CURRENT_VERSION = 1;

    public const string STORED_NAME = 'answer';

    public function __construct(
        public readonly int $version,
        public readonly ReplyType $type,
        public readonly string $stdout,
        public readonly string $stderr,
        public readonly int $exitCode,
    ) {}

    public static function of(ReplyType $type, string $stdout, string $stderr = '', int $exitCode = 0): self
    {
        return new self(self::CURRENT_VERSION, $type, $stdout, $stderr, $exitCode);
    }
}
