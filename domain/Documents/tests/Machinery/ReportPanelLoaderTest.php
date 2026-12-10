<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Machinery;

use Domain\Documents\Commands\CreateReport\CreateReportCommand;
use Domain\Documents\Data\ReportPanelInput;
use Domain\Documents\Exceptions\ReportMissing;
use Domain\Documents\Http\Loaders\ReportPanelLoader;
use Domain\Documents\Tests\TestCase;
use Illuminate\Validation\ValidationException;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * A report reads for a side panel by its number, with its text as safe HTML; an unknown number is missing and a key
 * that is no number is refused.
 */
#[TestsMachinery(ReportPanelLoader::class)]
final class ReportPanelLoaderTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_report_reads_by_its_number(): void
    {
        $this->journal->owner();
        $created = $this->journal->asOwner(
            new CreateReportCommand(
                title: 'Update',
                abstract: 'What changed',
                body: "# Update\n\nAll good.",
                projectId: TestProjectFactory::local()->id,
            ),
        )->get();
        $loader = $this->app->make(ReportPanelLoader::class);

        $shown = $loader(ReportPanelInput::validateAndCreate(['recordKey' => (string) $created->number]));

        $this->assertSame(
            ['Update', (string) $created->number, true],
            [$shown->title, $shown->number, str_contains($shown->bodyHtml, '<h1')],
        );
    }

    public function test_an_unknown_number_is_missing_and_a_key_that_is_no_number_is_refused(): void
    {
        $loader = $this->app->make(ReportPanelLoader::class);

        $this->assertThrows(
            fn () => $loader(ReportPanelInput::validateAndCreate(['recordKey' => '999'])),
            ReportMissing::class,
        );
        $this->assertThrows(
            fn () => ReportPanelInput::validateAndCreate(['recordKey' => '../7']),
            ValidationException::class,
        );
    }
}
