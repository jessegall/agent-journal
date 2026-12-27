<?php

declare(strict_types=1);

namespace Domain\Integrations\Http;

use App\Engine\Records\RecordReference;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ReaderExtension;
use Domain\Integrations\Events\RepositoryImportEvent;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Support\ImportStatusReader;
use Domain\Projects\Enums\ImportStatus;
use Domain\Projects\Events\ProjectEvent;
use Override;

/**
 * Adds to the page of an account the repositories it brought in last, each with how far it came.
 */
final readonly class ImportLinesReaderExtension implements ReaderExtension
{
    private const int SHOWN_IMPORTS = 20;

    public function __construct(private ImportStatusReader $statuses) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(RecordReaderData $reader, RecordReference $record): RecordReaderData
    {
        if (! $record->isOf(IntegrationAccount::class)) {
            return $reader;
        }

        $imports = IntegrationAccount::query()->findOrFail($record->id)->getRecentImports(self::SHOWN_IMPORTS)->all();

        return $reader->withSectionWhenSet(__('integrations.account.imports'), $this->linesOf(array_values($imports)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(RecordReference $record): array
    {
        return $record->isOf(IntegrationAccount::class) ? [RepositoryImportEvent::class, ProjectEvent::class] : [];
    }

    /**
     * Each import by its repository, with how far it came.
     *
     * @param  list<RepositoryImport>  $imports
     * @return list<ReaderLineData>
     */
    private function linesOf(array $imports): array
    {
        $projectIds = [];

        foreach ($imports as $import) {
            $projectIds[$import->fill_operation_id->get()] = $import->project_id->get();
        }

        $statuses = $this->statuses->statusesOf($projectIds);
        $lines = [];

        foreach ($imports as $import) {
            $lines[] = ReaderLineData::from([
                'text' => $import->repository,
                'note' => self::wordOf($statuses[$import->fill_operation_id->get()] ?? ImportStatus::Failed),
            ]);
        }

        return $lines;
    }

    /**
     * What the page calls the status.
     */
    private static function wordOf(ImportStatus $status): string
    {
        return match ($status) {
            ImportStatus::Preparing, ImportStatus::Filling => __('integrations.import_line.coming'),
            ImportStatus::Filled => __('integrations.import_line.cloned'),
            ImportStatus::Failed => __('integrations.import_line.failed'),
        };
    }
}
