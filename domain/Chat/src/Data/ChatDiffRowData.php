<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of a file edit's change: added, removed or kept as context, with its text.
 */
#[TypeScript]
final class ChatDiffRowData extends Data
{
    public const string ADDED = 'add';

    public const string REMOVED = 'del';

    public const string KEPT = 'context';

    public function __construct(
        public readonly string $type,
        public readonly string $text,
    ) {}

    /**
     * The row of a patch line: its first character says whether it was added, removed or kept.
     *
     * @return self
     */
    public static function fromString(string $line): self
    {
        $type = match (substr($line, 0, 1)) {
            '+' => self::ADDED,
            '-' => self::REMOVED,
            default => self::KEPT,
        };

        return new self($type, substr($line, 1));
    }
}
