<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A model or an effort an agent can be given, with what it is called.
 */
#[TypeScript]
final class AgentChoiceData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
    ) {}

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
}
