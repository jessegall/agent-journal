<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Shelves\Tests;

use Acme\TestLibrary\Shelves\Commands\PrintShelfLabels\PrintShelfLabelsCommand;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(PrintShelfLabelsCommand::class)]
final class PrintShelfLabelsTest extends EngineTestCase
{
    use MigratesFixtures;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->migrateFixtures(new ShelvesDomain()->migrations());
    }

    public function test_the_sheet_of_labels_is_downloaded_once_the_command_is_done(): void
    {
        $this->actor();

        File::delete(config('view.compiled').'/sheet.pdf');

        Http::fake(['labels.example/*' => Http::response('')]);

        $this->dispatch(new PrintShelfLabelsCommand());

        Http::assertSentCount(1);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [ShelvesDomain::class];
    }
}
