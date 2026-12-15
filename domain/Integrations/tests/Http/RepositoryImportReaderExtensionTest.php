<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Data\RecordReaderData;
use Domain\Integrations\Commands\StartRepositoryReimport\StartRepositoryReimportCommand;
use Domain\Integrations\Commands\UpdateRepositoryImport\UpdateRepositoryImportCommand;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Http\RepositoryImportReaderExtension;
use Domain\Integrations\Resources\RepositoryImportResource;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\Models\Project;

#[Tests(RepositoryImportReaderExtension::class)]
final class RepositoryImportReaderExtensionTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_failed_import_says_why_on_its_project(): void
    {
        $failed = $this->failedImport();

        $this->assertSame([__('integrations.reader_extension.clone_failed')], $this->fieldLabelsOf($failed));
    }

    public function test_a_retry_in_progress_shows_only_what_it_clones(): void
    {
        $failed = $this->failedImport();

        $this->dispatch(new StartRepositoryReimportCommand($failed->id));

        $this->assertSame([__('integrations.reader_extension.cloning')], $this->fieldLabelsOf($failed));
    }

    public function test_a_retry_that_cloned_leaves_no_old_failure_behind(): void
    {
        $failed = $this->failedImport();
        $again = $this->dispatch(new StartRepositoryReimportCommand($failed->id));

        $this->dispatch(new UpdateRepositoryImportCommand($again->id, UpdateRepositoryImportData::cloned()));

        $this->assertSame([], $this->fieldLabelsOf($failed));
    }

    /**
     * The labels of the fields the extension adds to the reader of the import's project.
     *
     * @param  RepositoryImportResource  $import
     * @return list<string>
     */
    private function fieldLabelsOf(RepositoryImportResource $import): array
    {
        $record = RecordReference::to(Project::class, $import->projectId->get());
        $reader = RecordReaderData::titled('Atlas');
        $extended = $this->app->make(RepositoryImportReaderExtension::class)->addTo($reader, $record);

        return array_column($extended->fields, 'label');
    }
}
