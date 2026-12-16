<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Domain\Projects\Enums\StorageOperationStatus;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * How far a piece of work on storage came, and how it ended: in plain words, with the volume it made when it made one.
 */
final class UpdateStorageOperationData extends JournalData
{
    /**
     * @param  StorageOperationStateData  $state  what the work's row keeps
     * @param  StorageStepResultData  $result  what the step found, which the project keeps
     */
    public function __construct(
        public readonly StorageOperationStateData $state,
        #[Present]
        public readonly StorageStepResultData $result,
    ) {}

    /**
     * The end of work that filled its volume from outside, in its one step.
     */
    public static function filled(): self
    {
        return self::from([
            'state' => [
                'status' => StorageOperationStatus::Done,
                'progress' => 1,
                'outcome' => '',
            ],
            'result' => StorageStepResultData::nothing(),
        ]);
    }

    /**
     * The end of work that failed before its first step was done, with why.
     */
    public static function failedWith(string $reason): self
    {
        return self::from([
            'state' => [
                'status' => StorageOperationStatus::Failed,
                'progress' => 0,
                'outcome' => $reason,
            ],
            'result' => StorageStepResultData::nothing(),
        ]);
    }
}
