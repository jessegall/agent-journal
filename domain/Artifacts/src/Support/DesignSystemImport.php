<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Artifacts\Commands\ImportDesignSystem\ImportDesignSystemCommand;
use Domain\Artifacts\Commands\RemoveArtifactFiles\RemoveArtifactFilesCommand;
use Domain\Artifacts\Commands\ReserveImportedFiles\ReserveImportedFilesCommand;
use Domain\Artifacts\Dto\HeldUpload;
use Domain\Artifacts\Dto\ScreenPlan;
use Domain\Artifacts\Dto\StagedFile;
use Domain\Artifacts\Resources\ArtifactResource;
use Domain\Artifacts\System\SystemIntake;
use Domain\Artifacts\System\SystemScreens;
use Throwable;

/**
 * Makes a design system of what a zip gave, as the person who brought it in.
 */
final readonly class DesignSystemImport
{
    public function __construct(
        private CommandBus $commands,
        private ArtifactStaging $staging,
        private ArtifactDisk $disk,
        private SystemScreens $screens,
        private UnnamedFileRemover $remover,
    ) {}

    /**
     * The new design system with its first version; nothing stays of it when any step fails.
     */
    public function import(SystemIntake $intake, string $title, bool $isDefault = false): ArtifactResource
    {
        [$files, $screens] = $this->staged($intake);

        try {
            return $this->commands->dispatch(new ImportDesignSystemCommand($title, $files, $screens, $isDefault));
        } catch (Throwable $failure) {
            $this->withdraw($files);

            throw $failure;
        }
    }

    /**
     * Keeps the bytes of the files with room taken for each, and reads which screens they make. A worker that stops
     * here leaves room taken without a version, which the sweep gives back.
     *
     * @param  SystemIntake  $intake
     * @return array{list<StagedFile>, list<ScreenPlan>}
     */
    private function staged(SystemIntake $intake): array
    {
        try {
            $screens = $this->screens->plan($this->digestsOf($intake->files), $this->byPath($intake->files));
            $fileIds = $this->commands->dispatch(new ReserveImportedFilesCommand($intake->files));
            $staged = [];

            foreach ($intake->files as $at => $file) {
                $this->disk->keep($file->held);

                $staged[] = new StagedFile($file->path, $file->held->digest, $fileIds[$at]);
            }

            return [$staged, $screens];
        } finally {
            $this->staging->discard($intake->files);
        }
    }

    /**
     * Gives back the room of the files and removes the bytes nothing else goes by.
     *
     * @param  list<StagedFile>  $files
     */
    private function withdraw(array $files): void
    {
        $this->commands->dispatch(new RemoveArtifactFilesCommand(array_column($files, 'fileId')));

        $this->remover->remove(array_values(array_unique(array_column($files, 'digest'))));
    }

    /**
     * @param  list<HeldUpload>  $files
     * @return array<string, string>
     */
    private function digestsOf(array $files): array
    {
        return array_map(static fn (HeldUpload $file): string => $file->held->digest, $this->byPath($files));
    }

    /**
     * @param  list<HeldUpload>  $files
     * @return array<string, HeldUpload>
     */
    private function byPath(array $files): array
    {
        return array_combine(array_column($files, 'path'), $files);
    }
}
