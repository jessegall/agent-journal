<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos;

use Domain\Tasks\Models\Task;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A task's long texts, which a read gives only when it asks for them: its brief, result note and reasons.
 *
 * @deprecated
 */
#[MapInputName(SnakeCaseMapper::class)]
final class TaskText extends Dto
{
    public function __construct(
        public readonly string $brief,
        public readonly string|null $resultNote = null,
        public readonly string|null $blockReason = null,
        public readonly string|null $cancelReason = null,
    ) {}

    /**
     * A task's long texts.
     */
    public static function ofTask(Task $task): self
    {
        return self::from($task->only(['brief', 'result_note', 'block_reason', 'cancel_reason']));
    }
}
