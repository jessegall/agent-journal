<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\SystemBridge\Contracts\SystemBridge;
use Domain\Projects\Models\Project;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The step that links a project's folder by a command run in it, in the setup and in the add project dialog: the
 * command and when it stops working, or the folder that waits for confirmation or the end of the link, and the step's
 * texts.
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
    public string $expiresLabel {
        get => __('projects.pages.setups.local.expires_label');
    }

    /**
     * @param  string|Optional  $command  the command that links the folder it runs in, while its code waits
     * @param  string|Optional  $expiresAt  when the command stops working, as an ISO 8601 time, while its code waits
     * @param  LinkNoticeData|Optional  $notice  what shows in the command's place once its code is used or gone
     * @param  string|Optional  $bridgeNote
     * @param  bool  $isLinked  whether the folder is linked, so the step moves on
     */
    public function __construct(
        public readonly string|Optional $command,
        public readonly string|Optional $expiresAt,
        public readonly LinkNoticeData|Optional $notice,
        public readonly string|Optional $bridgeNote,
        public readonly bool $isLinked,
    ) {}

    /**
     * The command that links the project's folder, or what stands in its place once its code is used or gone.
     */
    public static function fromProject(Project $project): self
    {
        $command = $project->linkCommand()->getOrElse(Optional::create());
        $isLinked = $project->isLinked();
        $expiresAt = $project->linkCodeExpiry()->getOrElse(Optional::create());
        $notice = self::noticeOf($project, $command, $isLinked);
        $bridgeNote = __('projects.pages.setups.local.bridge_note');

        return new self($command, $expiresAt, $notice, $bridgeNote, $isLinked);
    }

    /**
     * The command without the note about the system bridge where the note says nothing: the bridge is on, or the
     * journal runs on a server, where it is never offered.
     */
    public function withBridgeOf(SystemBridge $bridge): self
    {
        if ($bridge->isOn() || $bridge->isOffered() === false) {
            return clone ($this, ['bridgeNote' => Optional::create()]);
        }

        return $this;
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

    /**
     * The end of the link once its command no longer works; none while the command waits or the folder is linked.
     */
    private static function noticeOf(
        Project $project,
        string|Optional $command,
        bool $isLinked,
    ): LinkNoticeData|Optional {
        if ($command instanceof Optional && ! $isLinked) {
            return LinkNoticeData::ended($project);
        }

        return Optional::create();
    }
}
