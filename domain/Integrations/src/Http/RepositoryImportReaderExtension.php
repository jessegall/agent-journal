<?php

declare(strict_types=1);

namespace Domain\Integrations\Http;

use App\Engine\Records\RecordReference;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ReaderExtension;
use Domain\Integrations\Events\RepositoryImportEvent;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Projects\Models\Project;
use Override;

/**
 * Says on a project's page that its repository is still being cloned, with the branch and commit it clones, or why the
 * clone failed.
 */
final readonly class RepositoryImportReaderExtension implements ReaderExtension
{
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

        $cloning = RepositoryImport::query()->cloningInto($record->id)->option();
        $failed = RepositoryImport::query()->failedInto($record->id)->option();

        $withClone = $cloning->map(
            fn (RepositoryImport $import): RecordReaderData => self::withClone($reader, $import),
        )->getOrElse($reader);

        return $failed->map(
            fn (RepositoryImport $import): RecordReaderData => self::withFailure($withClone, $import),
        )->getOrElse($withClone);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function invalidatedBy(RecordReference $record): array
    {
        if ($record->isOf(Project::class)) {
            return [RepositoryImportEvent::class];
        }

        return [];
    }

    /**
     * The reader with what is being cloned.
     */
    private static function withClone(RecordReaderData $reader, RepositoryImport $import): RecordReaderData
    {
        return $reader->withField(__('integrations.reader_extension.cloning'), self::cloningOf($import));
    }

    /**
     * The reader with why the clone failed.
     */
    private static function withFailure(RecordReaderData $reader, RepositoryImport $import): RecordReaderData
    {
        return $reader->withField(__('integrations.reader_extension.clone_failed'), $import->note);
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
