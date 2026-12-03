<?php

declare(strict_types=1);

namespace App\Profiles\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Resource;

final class ScriptEditorBindingResource extends Resource
{
    public function __construct(
        public readonly string $id,
        public readonly string $agentId,
        public readonly string $inboxId,
        public readonly int $generation,
        public readonly CarbonImmutable $dueAt,
        public readonly CarbonImmutable|null $stoppedAt,
    ) {}
}
