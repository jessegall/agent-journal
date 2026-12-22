<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\Option;
use App\Http\Enums\StateTone;

/**
 * How the Docker of one folder of a project stands now.
 */
enum DockerState
{
    use ComparesSelf;
    case Running;
    case Stopped;
    case Refused;
    case Unknown;

    /**
     * What the state is called.
     */
    public function label(): string
    {
        return match ($this) {
            self::Running => __('projects.docker.running'),
            self::Stopped => __('projects.docker.stopped'),
            self::Refused => __('projects.docker.refused'),
            self::Unknown => __('projects.docker.unknown'),
        };
    }

    /**
     * What the state is called beside a folder, where a line under it says more.
     */
    public function shortLabel(): string
    {
        if ($this === self::Refused) {
            return __('projects.docker.not_started');
        }

        return $this->label();
    }

    /**
     * What to do about the state; none while there is nothing to do.
     *
     * @return Option<string>
     */
    public function line(): Option
    {
        return Option::when($this === self::Refused, $this->label(...));
    }

    /**
     * The colour of the state.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Running => StateTone::Good,
            self::Stopped => StateTone::Quiet,
            self::Refused, self::Unknown => StateTone::Warn,
        };
    }
}
