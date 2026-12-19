<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Enums\StorageOperationStatus;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * How far a piece of work on storage came, and how it ended: in plain words, with the volume it made when it made one.
 */
final class UpdateStorageOperationData extends CommandData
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
     * The values, checked by their rules.
     */
    public static function new(StorageOperationStateData $state, StorageStepResultData $result): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The end of work that filled its volume from outside, in its one step.
     */
    public static function filled(): self
    {
        $state = StorageOperationStateData::from([
            'status' => StorageOperationStatus::Done,
            'progress' => 1,
        ]);

        return self::new($state, StorageStepResultData::nothing());
    }

    /**
     * The end of work that failed before its first step was done, with why when it is known.
     *
     * @param  Option<string>  $reason
     * @return self
     */
    public static function failedWith(Option $reason = new None()): self
    {
        $state = StorageOperationStateData::from([
            'status' => StorageOperationStatus::Failed,
            'progress' => 0,
            'outcome' => $reason,
        ]);

        return self::new($state, StorageStepResultData::nothing());
    }
}
