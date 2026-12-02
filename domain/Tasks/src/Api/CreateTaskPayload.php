<?php

declare(strict_types=1);

namespace Domain\Tasks\Api;

use App\Api\Attributes\Endpoint;
use App\Api\Contracts\Domains\ApiPayload;
use App\Api\Support\Casts\CallKeyCast;
use App\Api\Support\Transformers\CallKeyTransformer;
use App\Processes\Enums\ApiEffect;
use App\Processes\Enums\ReceiptOwner;
use App\Support\CallKey;
use Domain\Tasks\Models\Task;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

/**
 * Files a new open task.
 *
 * @implements ApiPayload<TaskNamed>
 */
#[MapName(SnakeCaseMapper::class)]
#[Endpoint('tasks/create', 'POST', TaskNamed::class, ApiEffect::KeyedWrite, ReceiptOwner::CommandBus)]
final class CreateTaskPayload extends Data implements ApiPayload
{
    public function __construct(
        #[Max(Task::TITLE_CHARACTER_LIMIT)]
        public readonly string $title,
        #[Max(Task::NOTE_CHARACTER_LIMIT)]
        public readonly string $brief,
        #[LiteralTypeScriptType('string')]
        #[MapName('request_key'), WithCast(CallKeyCast::class), WithTransformer(CallKeyTransformer::class)]
        public readonly CallKey $requestKey,
    ) {}
}
