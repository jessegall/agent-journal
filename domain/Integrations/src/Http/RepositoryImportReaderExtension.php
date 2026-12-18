<?php

declare(strict_types=1);

namespace Domain\Integrations\Http;

use App\Engine\Records\RecordReference;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ReaderExtension;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Events\RepositoryImportEvent;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Projects\Models\Project;
use Override;

/**
 * Says on a project's page that its repository is still being cloned, with the branch and commit it clones, or why the
 * clone failed, by the project's newest import alone.
 */
final readonly class RepositoryImportReaderExtension implements ReaderExtension
{
    /**
     * The short commit length.
     */
    private const int SHORT_COMMIT_LENGTH = 7;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(RecordReaderData $reader, RecordReference $record): RecordReaderData
    {
        if (! $record->isOf(Project::class)) {
            return $reader;
        }

        foreach (RepositoryImport::query()->forProject($record->id)->newestNumberFirst()->option() as $newest) {
            return self::withImport($reader, $newest);
        }

        return $reader;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(RecordReference $record): array
    {
        if ($record->isOf(Project::class)) {
            return [
                RepositoryImportEvent::class,
            ];
        }

        return [];
    }

    /**
     * The reader with what the newest import clones while it waits, or why it failed; a cloned one adds nothing.
     */
    private static function withImport(RecordReaderData $reader, RepositoryImport $newest): RecordReaderData
    {
        return match ($newest->status) {
            RepositoryImportStatus::Waiting => self::withClone($reader, $newest),
            RepositoryImportStatus::Failed => self::withFailure($reader, $newest),
            RepositoryImportStatus::Cloned => $reader,
        };
    }

    /**
     * The reader with what is being cloned.
     */
    private static function withClone(RecordReaderData $reader, RepositoryImport $import): RecordReaderData
    {
        return $reader->withField(__('integrations.reader_extension.cloning'), self::cloningOf($import));
    }

    /**
     * The reader with why the clone failed, when the import says why.
     */
    private static function withFailure(RecordReaderData $reader, RepositoryImport $import): RecordReaderData
    {
        foreach ($import->note as $note) {
            return $reader->withField(__('integrations.reader_extension.clone_failed'), $note);
        }

        return $reader;
    }

    /**
     * The repository, the branch and the short commit the import clones.
     */
    private static function cloningOf(RepositoryImport $import): string
    {
        $commit = substr($import->commit, 0, self::SHORT_COMMIT_LENGTH);

        return __('integrations.reader_extension.cloning_value', [
            'repository' => $import->repository,
            'branch' => $import->branch,
            'commit' => $commit,
        ]);
    }
}
