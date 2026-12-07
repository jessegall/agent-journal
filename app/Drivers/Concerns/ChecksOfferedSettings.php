<?php

declare(strict_types=1);

namespace App\Drivers\Concerns;

use App\Agents\Exceptions\SessionSettingRefused;
use App\Drivers\Contracts\AgentDriver;

/**
 * Refuses a model or effort outside the driver’s offered settings.
 *
 * @phpstan-require-implements AgentDriver
 */
trait ChecksOfferedSettings
{
    /** @throws SessionSettingRefused */
    public function assertOffersModel(string $model): void
    {
        if (! in_array($model, $this->models(), true)) {
            throw SessionSettingRefused::notOffered('model', $model, $this->label());
        }
    }

    /** @throws SessionSettingRefused */
    public function assertOffersEffort(string $effort): void
    {
        if (! in_array($effort, $this->efforts(), true)) {
            throw SessionSettingRefused::notOffered('effort', $effort, $this->label());
        }
    }
}
