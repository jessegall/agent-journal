<?php

declare(strict_types=1);

namespace Domain\Integrations\Http;

use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypeRegistry;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ReaderExtension;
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

    public function __construct(private RecordTypeRegistry $types) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(RecordReaderData $reader, RecordReference $record): RecordReaderData
    {
        $isProject = $this->types->findClassOf($record->type)->getOrElse('') === Project::class;

        if (! $isProject) {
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
