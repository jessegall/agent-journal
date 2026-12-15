<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\SystemBridge\SystemBridge;
use Domain\Projects\Enums\ProjectLinkStatus;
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
     */
    public function __construct(
        public readonly string|Optional $command,
        public readonly string|Optional $expiresAt,
        public readonly LinkNoticeData|Optional $notice,
        public readonly string|Optional $bridgeNote,
    ) {}

    /**
     * The command that links the project's folder, or what stands in its place once its code is used or gone.
     */
    public static function fromProject(Project $project): self
    {
        $command = $project->linkCommandLine()->getOrElse(Optional::create());
        $expiresAt = $project->linkCodeExpiry()->getOrElse(Optional::create());
        $notice = self::noticeOf($project);
        $bridgeNote = __('projects.pages.setups.local.bridge_note');

        return new self($command, $expiresAt, $notice, $bridgeNote);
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
     * The folder that waits for the owner's confirmation, or the end of the link once its command no longer works; none
     * while the command waits or the folder is linked.
     */
    private static function noticeOf(Project $project): LinkNoticeData|Optional
    {
        $isReported = $project->linkStatus()->filter(ProjectLinkStatus::Reported->is(...))->isDefined();

        if ($isReported) {
            return LinkNoticeData::reported($project);
        }

        $isEnded = $project->linkCommandLine()->isEmpty() && ! $project->isLinked();

        if ($isEnded) {
            return LinkNoticeData::ended($project);
        }

        return Optional::create();
    }
}
