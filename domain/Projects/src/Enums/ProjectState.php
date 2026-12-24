<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Enums\StateTone;

/**
 * How a project stands that waits for no files on this server: whether agents can work in it, and else why not.
 */
enum ProjectState
{
    use ComparesSelf;

    case Ready;
    case ComputerOffline;
    case NoServerFiles;
    case NoFiles;

    /**
     * What the state is called.
     */
    public function label(): string
    {
        return match ($this) {
            self::Ready => __('projects.page.state.ready'),
            self::ComputerOffline => __('projects.page.state.computer_offline'),
            self::NoServerFiles => __('projects.page.state.no_server_files'),
            self::NoFiles => __('projects.page.state.no_files'),
        };
    }

    /**
     * The colour of the state.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Ready => StateTone::Good,
            self::ComputerOffline => StateTone::Warn,
            self::NoServerFiles, self::NoFiles => StateTone::Quiet,
        };
    }
}
