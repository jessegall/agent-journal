<?php

declare(strict_types=1);

namespace Domain\Integrations\Http;

use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypeRegistry;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ReaderAddition;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Projects\Models\Project;
use Override;

/**
 * Says on a project's page that its repository is still being cloned, with the branch and commit it clones, or why the
 * clone failed.
 */
final readonly class RepositoryImportReaderAddition implements ReaderAddition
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

        foreach (RepositoryImport::query()->cloningInto($record->id)->option() as $import) {
            $reader = $reader->withField(__('integrations.reader_addition.cloning'), self::cloningOf($import));
        }

        foreach (RepositoryImport::query()->failedInto($record->id)->option() as $import) {
            $reader = $reader->withField(__('integrations.reader_addition.clone_failed'), $import->note);
        }

        return $reader;
    }

    /**
     * The repository, the branch and the short commit the import clones.
     */
    private static function cloningOf(RepositoryImport $import): string
    {
        $commit = substr($import->commit, 0, self::SHORT_COMMIT_LENGTH);

        return __('integrations.reader_addition.cloning_value', [
            'repository' => $import->repository,
            'branch' => $import->branch,
            'commit' => $commit,
        ]);
    }
}
