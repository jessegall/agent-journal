<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Domain\Projects\Models\Project;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The step that links a project's folder by a command run in it, in the setup and in the add project dialog: the
 * command, when it stops working, and the step's texts.
 */
#[TypeScript]
final class LinkCommandData extends JournalData
{
    /**
     * What the user should know before running the command, in order.
     *
     * @var list<string>
     */
    #[Computed]
    public array $steps {
        get => [
            __('projects.pages.setups.local.step_lines.agents_run_in'),
            __('projects.pages.setups.local.step_lines.they_use_your'),
            __('projects.pages.setups.local.step_lines.your_machine_must'),
        ];
    }

    #[Computed]
    public string $continueLabel {
        get => __('projects.pages.setups.local.continue_label');
    }

    #[Computed]
    public string $commandLine {
        get => __('projects.pages.setups.local.command_line');
    }

    #[Computed]
    public string $copyLabel {
        get => __('projects.pages.setups.local.copy_label');
    }

    #[Computed]
    public string $copiedLabel {
        get => __('projects.pages.setups.local.copied_label');
    }

    #[Computed]
    public string $waitingLabel {
        get => __('projects.pages.setups.local.waiting_label');
    }

    #[Computed]
    public string $bridgeNote {
        get => __('projects.pages.setups.local.bridge_note');
    }

    #[Computed]
    public string $expiresLabel {
        get => __('projects.pages.setups.local.expires_label');
    }

    /**
     * @param  string  $command  the command that links the folder it runs in; empty once no code waits
     * @param  string  $expiresAt  when the command stops working, as an ISO 8601 time; empty once no code waits
     */
    public function __construct(
        public readonly string $command,
        public readonly string $expiresAt,
    ) {}

    /**
     * The command that links the project's folder.
     */
    public static function fromProject(Project $project): self
    {
        $command = $project->linkCommandLine()->getOrElse('');
        $expiresAt = $project->linkCodeExpiry()->getOrElse('');

        return new self($command, $expiresAt);
    }

    /**
     * The step's title.
     */
    public static function title(): string
    {
        return __('projects.pages.setups.local.title');
    }

    /**
     * The line under the step's title.
     */
    public static function line(): string
    {
        return __('projects.pages.setups.local.line');
    }
}
