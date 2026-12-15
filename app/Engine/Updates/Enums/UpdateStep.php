<?php

declare(strict_types=1);

namespace App\Engine\Updates\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The three steps of an update, in order, as the host updater writes them in the status file.
 */
enum UpdateStep: string
{
    use ComparesSelf;
    case Build = 'build';
    case Install = 'install';
    case Restart = 'restart';

    /**
     * Where the step stands among the three, counting from 1.
     */
    public function number(): int
    {
        return match ($this) {
            self::Build => 1,
            self::Install => 2,
            self::Restart => 3,
        };
    }

    /**
     * The step as the owner reads it in a line: build, install or restart.
     */
    public function label(): string
    {
        return match ($this) {
            self::Build => __('core.engine.updates.update_step.label.build'),
            self::Install => __('core.engine.updates.update_step.label.install'),
            self::Restart => __('core.engine.updates.update_step.label.restart'),
        };
    }

    /**
     * The step as the owner reads it after "failed while": building, installing or restarting.
     */
    public function progressive(): string
    {
        return match ($this) {
            self::Build => __('core.engine.updates.update_step.progressive.build'),
            self::Install => __('core.engine.updates.update_step.progressive.install'),
            self::Restart => __('core.engine.updates.update_step.progressive.restart'),
        };
    }

    /**
     * What the journal says while the step runs.
     */
    public function detail(): string
    {
        return match ($this) {
            self::Build => __('core.pages.settings.update_bar.detail.build'),
            self::Install => __('core.pages.settings.update_bar.detail.install'),
            self::Restart => __('core.pages.settings.update_bar.detail.restart'),
        };
    }
}
