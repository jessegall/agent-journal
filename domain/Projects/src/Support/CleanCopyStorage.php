<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\DockerUsageReader;
use App\Engine\Docker\Dto\DockerUsage;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Docker\Dto\VolumeRemoval;
use App\Engine\Docker\UnchangedVolumeRemover;
use App\Engine\Settings\Contracts\InstallationId;
use App\Engine\Storage\Contracts\ClearableStorageSource;
use App\Engine\Storage\Dto\StorageShare;
use App\Engine\Storage\Enums\StorageKind;
use Carbon\CarbonImmutable;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Enums\StoragePurpose;
use Domain\Projects\Models\ProjectCheckout;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * The volumes with the clean copies of projects, which the next copy makes again.
 */
final readonly class CleanCopyStorage implements ClearableStorageSource
{
    public function __construct(
        private DockerService $docker,
        private InstallationId $installation,
        private DockerUsageReader $usage,
        private UnchangedVolumeRemover $remover,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function storageShares(): array
    {
        $volumes = $this->volumes();
        $usage = $this->usage->read();
        $names = array_column($volumes, 'name');
        $bytes = $usage->bytesOfVolumes($names);
        $clearable = array_column(self::clearableVolumes($volumes, $usage), 'name');

        return [StorageShare::measuredNow(StorageKind::CleanCopies, $bytes, $usage->bytesOfVolumes($clearable))];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function clearedKind(): StorageKind
    {
        return StorageKind::CleanCopies;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function clearOldest(int $bytes): int
    {
        $usage = $this->usage->read();
        $volumes = self::clearableVolumes($this->volumes(), $usage);
        $freed = 0;

        usort($volumes, static fn (VolumeInspection $one, VolumeInspection $other): int => $one->createdAt <=> $other->createdAt);

        foreach ($volumes as $volume) {
            if ($freed >= $bytes) {
                break;
            }

            // Docker refuses one a copy is being made from, which is tried again later.
            if (rescue(fn (): bool => $this->remove($volume), false)) {
                $freed += $usage->bytesOfVolumes([$volume->name]);
            }
        }

        return $freed;
    }

    /**
     * The old volumes that no container or active or recent worktree uses.
     *
     * @param  list<VolumeInspection>  $volumes
     * @param  DockerUsage  $usage
     * @return list<VolumeInspection>
     */
    private static function clearableVolumes(array $volumes, DockerUsage $usage): array
    {
        $cutoff = CarbonImmutable::now()->subHour();
        $unused = array_flip($usage->unusedVolumes);

        $candidates = array_filter(
            $volumes,
            static fn (VolumeInspection $volume): bool => isset($unused[$volume->name])
                && CarbonImmutable::parse($volume->createdAt)->lessThanOrEqualTo($cutoff),
        );

        $storageIds = [];

        foreach ($candidates as $volume) {
            array_push($storageIds, ...$volume->storageId());
        }

        $held = ProjectCheckout::query()
            ->whereIn('source_id', $storageIds)
            ->where('mode', FolderMode::Worktree)
            ->where(static fn (Builder $checkouts): Builder => $checkouts
                ->whereNot('status', ProjectCheckoutStatus::Ended)
                ->orWhere('updated_at', '>', $cutoff))
            ->distinct()
            ->pluck('source_id')
            ->all();

        return array_values(array_filter(
            $candidates,
            static fn (VolumeInspection $volume): bool => array_intersect([...$volume->storageId()], $held) === [],
        ));
    }

    /**
     * Removes the volume while it is unchanged.
     */
    private function remove(VolumeInspection $volume): bool
    {
        return $this->remover->remove(new VolumeRemoval(VolumeInspectionData::fromVolumeInspection($volume)));
    }

    /**
     * The volumes of the installation that hold clean copies.
     *
     * @return list<VolumeInspection>
     */
    private function volumes(): array
    {
        $volumes = $this->docker->volumes($this->installation->value());

        return array_values(array_filter(
            $volumes,
            static fn (VolumeInspection $volume): bool => $volume->hasPurpose(StoragePurpose::CleanCopies->value),
        ));
    }
}
