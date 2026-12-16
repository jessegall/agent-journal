<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests;

use App\Drivers\Dto\StagedFile;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Toolkits\Catalog\CatalogueEntrySource;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Dto\ReleaseFile;
use Domain\Toolkits\Images\StepRecipeReader;
use PHPUnit\Framework\Attributes\TestWith;

#[Tests(StepRecipeReader::class)]
final class StepRecipeReaderTest extends EngineTestCase
{
    #[TestWith(['search-tools'])]
    #[TestWith(['python-runtime'])]
    public function test_a_shipped_step_holds_or_fetches_every_file_its_recipe_copies_on_each_platform(string $key): void
    {
        $this->dispatch(new ImportToolkitCatalogueCommand());

        $pin = EntryReferenceData::from(['key' => $key, 'version' => 1]);
        $step = $this->app->make(CatalogueEntrySource::class)->entries([$pin])["{$key}@1"];
        $recipe = $this->app->make(StepRecipeReader::class)->recipeOf($step);
        $reviewed = array_map(static fn (StagedFile $file): string => $file->destination, $recipe->reviewedFiles);

        preg_match_all('/^(?:COPY|ADD) (\S+) /m', $recipe->dockerfile, $copied);

        sort($copied[1]);

        foreach ([
            'linux/amd64',
            'linux/arm64',
        ] as $platform) {
            $fetched = array_map(static fn (ReleaseFile $file): string => $file->target, $recipe->releaseFilesFor($platform));

            $present = [
                ...$reviewed,
                ...$fetched,
            ];

            sort($present);

            $this->assertSame($copied[1], $present);
        }
    }
}
