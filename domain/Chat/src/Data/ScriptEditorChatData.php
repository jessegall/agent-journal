<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ScriptEditorChatData extends Data
{
    public function __construct(
        public readonly string $startAddress,
        public readonly string|null $replaceAddress,
        public readonly string|null $removeAddress,
        public readonly bool $isStopped,
        public readonly ChatData|Optional $chat,
        public readonly string|null $placement = null,
    ) {}
}
