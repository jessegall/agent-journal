<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\Option;
use Domain\Projects\Data\ProjectMomentData;
use Domain\Projects\Dto\WorkingAgent;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBackup;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectTransfer;
use Domain\Projects\Models\StorageOperation;

/**
 * Reads what happened in a project lately, from the times of its transfers, separate copies, backups and moved files, and
 * when it was added.
 */
final readonly class ProjectMomentReader
{
    public function __construct(private ActorNameReader $names) {}

    /**
     * The moments, in no order.
     *
     * @param  Project  $project
     * @return list<ProjectMomentData>
     */
    public function momentsOf(Project $project): array
    {
        $names = $this->names->namesOfOwners($project->recentCopies);

        $copyOf = static fn (ProjectCheckout $copy): ProjectMomentData => self::copyMomentOf(
            $copy,
            $names[$copy->actor_id],
        );

        return [
            ...$project->recentTransfers->map(self::transferMomentOf(...)),
            ...$project->recentCopies->map($copyOf),
            ...$project->recentBackups->map(self::backupMomentOf(...)),
            ...$project->recentMoves->map(self::moveMomentOf(...)),
            ...Option::fromValue($project->created_at)->map(
                ProjectMomentData::at(?, __('projects.page.moments.added')),
            ),
        ];
    }

    /**
     * When each agent started that says so.
     *
     * @param  list<WorkingAgent>  $agents
     * @return list<ProjectMomentData>
     */
    public static function startsOf(array $agents): array
    {
        $moments = [];

        foreach ($agents as $agent) {
            foreach ($agent->startedAt as $startedAt) {
                $text = __('projects.page.moments.started', ['name' => $agent->name]);

                $moments[] = ProjectMomentData::at($startedAt, $text);
            }
        }

        return $moments;
    }

    /**
     * Files that were sent to this server or got from it, with how many.
     */
    private static function transferMomentOf(ProjectTransfer $transfer): ProjectMomentData
    {
        $key = match ($transfer->direction) {
            TransferDirection::Send => 'projects.page.moments.sent',
            TransferDirection::Get => 'projects.page.moments.got',
        };

        return ProjectMomentData::at($transfer->updated_at, trans_choice($key, $transfer->countChosen()));
    }

    /**
     * A separate copy an agent got, with its branch.
     */
    private static function copyMomentOf(ProjectCheckout $copy, string $name): ProjectMomentData
    {
        $text = $copy->branch
            ->map(static fn (string $branch): string => __('projects.page.moments.copy_on_branch', [
                'name' => $name,
                'branch' => $branch,
            ]))
            ->getOrCall(static fn (): string => __('projects.page.moments.copy', ['name' => $name]));

        return ProjectMomentData::at($copy->created_at, $text);
    }

    /**
     * A backup that was made, and whether it was tested.
     */
    private static function backupMomentOf(ProjectBackup $backup): ProjectMomentData
    {
        $text = $backup->is_restore_tested
            ? __('projects.page.moments.backed_up_and_tested')
            : __('projects.page.moments.backed_up');

        return ProjectMomentData::at($backup->created_at, $text);
    }

    /**
     * Files that were moved to this server's storage or restored from a backup.
     */
    private static function moveMomentOf(StorageOperation $operation): ProjectMomentData
    {
        $text = $operation->type->is(StorageOperationType::Restore)
            ? __('projects.page.moments.restored')
            : __('projects.page.moments.moved');

        return ProjectMomentData::at($operation->updated_at, $text);
    }
}
