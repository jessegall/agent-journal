<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use Domain\Plugins\Enums\ReviewTime;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One choice of a menu for the reviews of a plugin.
 */
#[TypeScript]
final class ReviewChoiceData extends JournalData
{
    public function __construct(public readonly string $value, public readonly string $label) {}

    /**
     * The choice of a model.
     */
    public static function fromModel(DriverModel $model): self
    {
        return new self($model->key(), $model->label());
    }

    /**
     * The choice of an effort.
     */
    public static function fromEffort(DriverEffort $effort): self
    {
        return new self($effort->key(), $effort->label());
    }

    /**
     * The choice of how long a review may take.
     */
    public static function fromTime(ReviewTime $time): self
    {
        return new self((string) $time->value, $time->label());
    }
}
