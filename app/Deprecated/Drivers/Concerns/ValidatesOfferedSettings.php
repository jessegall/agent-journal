<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Concerns;

use App\Agents\Exceptions\SessionSettingRefused;
use App\Deprecated\Drivers\Contracts\AgentDriver;

/**
 * Refuses a model or effort outside the driver’s offered settings.
 *
 * @phpstan-require-implements AgentDriver
 *
 * @deprecated
 */
trait ValidatesOfferedSettings
{
    /**
     * @throws SessionSettingRefused
     */
    public function assertOffersModel(string $model): void
    {
        if (! $this->offersModel($model)) {
            throw SessionSettingRefused::notOffered('model', $model, $this->label());
        }
    }

    /**
     * @throws SessionSettingRefused
     */
    public function assertOffersEffort(string $effort): void
    {
        if (! $this->offersEffort($effort)) {
            throw SessionSettingRefused::notOffered('effort', $effort, $this->label());
        }
    }

    private function offersModel(string $model): bool
    {
        return in_array($model, $this->models(), true);
    }

    private function offersEffort(string $effort): bool
    {
        return in_array($effort, $this->efforts(), true);
    }
}
