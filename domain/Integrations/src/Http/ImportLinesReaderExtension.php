<?php

declare(strict_types=1);

namespace Domain\Integrations\Http;

use App\Engine\Records\RecordReference;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderAdditionData;
use App\Http\Data\ReaderLineData;
use App\Http\Enums\ReaderPart;
use App\Http\Pages\Contracts\ReaderExtension;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Enums\ImportCheck;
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
    public function part(): ReaderPart
    {
        return ReaderPart::Additions;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(ReaderAdditionData $added, RecordReference $record): ReaderAdditionData
    {
        if (! $record->isOf(IntegrationAccount::class)) {
            return $added;
        }

        $account = IntegrationAccount::query()->findOrFail($record->id);
        $imports = $account->getRecentImports(self::SHOWN_IMPORTS)->all();

        return $added->withSectionWhenSet(__('integrations.account.imports'), $this->linesOf(array_values($imports)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(RecordReference $record): array
    {
        if ($record->isOf(IntegrationAccount::class)) {
            return [RepositoryImportEvent::class, ProjectEvent::class];
        }

        return [];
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
            if ($import->check_status->is(ImportCheck::Passed)) {
                $projectIds[$import->fill_operation_id->get()] = $import->project_id->get();
            }
        }

        $statuses = $this->statuses->statusesOf($projectIds);

        return array_map(
            static fn (RepositoryImport $import): ReaderLineData => self::lineOf($import, $statuses),
            $imports,
        );
    }

    /**
     * The line of one import: being checked, refused with Try again, or how far its files came.
     *
     * @param  RepositoryImport  $import
     * @param  array<string, ImportStatus>  $statuses
     * @return ReaderLineData
     */
    private static function lineOf(RepositoryImport $import, array $statuses): ReaderLineData
    {
        return match ($import->check_status) {
            ImportCheck::Checking => ReaderLineData::withNote(
                $import->repository,
                __('integrations.import_line.checking'),
            ),
            ImportCheck::Refused => self::refusedLineOf($import),
            ImportCheck::Passed => ReaderLineData::from([
                'text' => $import->repository,
                'note' => self::wordOf($statuses[$import->fill_operation_id->get()] ?? ImportStatus::Failed),
                'href' => route('projects.show', $import->project_id->get()),
            ]),
        };
    }

    /**
     * Why the import was refused, with the request to make again.
     */
    private static function refusedLineOf(RepositoryImport $import): ReaderLineData
    {
        $values = ['repository' => $import->repository];

        foreach ($import->branch as $branch) {
            $values['branch'] = $branch;
        }

        $again = PageActionData::ofCommand(
            __('integrations.import_line.try_again'),
            CreateRepositoryImportCommand::class,
            $import->account_id,
            $values,
        );

        return ReaderLineData::withLineAndAction(
            $import->repository,
            $import->refusal->get()->words($import->repository, $import->branch),
            $again,
        );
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
