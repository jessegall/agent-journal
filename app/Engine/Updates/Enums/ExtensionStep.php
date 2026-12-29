<?php

declare(strict_types=1);

namespace App\Engine\Updates\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The six steps of a run for an extension, in order, as the host updater writes them in the status file.
 */
enum ExtensionStep: string
{
    use ComparesSelf;
    case Fetch = 'fetch';
    case Build = 'build';
    case Backup = 'backup';
    case Try = 'try';
    case Tables = 'tables';
    case Switch = 'switch';

    /**
     * Where the step stands among the six, counting from 0.
     */
    public function position(): int
    {
        return (int) array_search($this, self::cases(), true);
    }

    /**
     * Whether Stop still ends a run of the change in this step: an install until it switches over, a removal only while
     * the journal without the extension is not yet being switched to.
     */
    public function canStop(ExtensionChange $change): bool
    {
        if ($change->is(ExtensionChange::Install)) {
            return ! $this->is(self::Switch);
        }

        return $this->is(self::Fetch) || $this->is(self::Build);
    }

    /**
     * The step as the screen names it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Fetch => __('core.engine.extensions.step.fetch'),
            self::Build => __('core.engine.extensions.step.build'),
            self::Backup => __('core.engine.extensions.step.backup'),
            self::Try => __('core.engine.extensions.step.try'),
            self::Tables => __('core.engine.extensions.step.tables'),
            self::Switch => __('core.engine.extensions.step.switch'),
        };
    }
}
