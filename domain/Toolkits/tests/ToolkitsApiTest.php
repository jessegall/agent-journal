<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Contracts;
use Domain\Toolkits\Enums\ProbeStatus;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\WorksToolkitAttempts;
use Domain\Toolkits\ToolkitsApi;
use Illuminate\Support\Facades\DB;

#[Tests(ToolkitsApi::class)]
final class ToolkitsApiTest extends EngineTestCase
{
    use RequestsToolkitBuilds;
    use WorksToolkitAttempts;

    public function test_the_newest_versions_of_a_choice_stand_in_one_order_however_it_was_chosen(): void
    {
        $this->actor();

        $this->dispatch(new ImportToolkitCatalogueCommand());

        $toolkits = $this->domain(Contracts\ToolkitsApi::class);
        $first = $toolkits->manifestOf(['search', 'python-toolkit']);
        $second = $toolkits->manifestOf(['python-toolkit', 'search']);
        $sorted = $first->newestVersions;

        ksort($sorted);

        $this->assertSame($sorted, $first->newestVersions);
        $this->assertSame($first->newestVersions, $second->newestVersions);
        $this->assertEqualsCanonicalizing(array_unique($first->keys()), array_keys($first->newestVersions));
    }

    public function test_more_images_ask_no_more_of_the_database(): void
    {
        $this->actor();
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->dispatch(new ImportToolkitCatalogueCommand());
        $this->observeTarget('claude');

        $search = $this->finishedDigestOf('search@1');
        $python = $this->finishedDigestOf('python-toolkit@1');
        $toolkits = $this->domain(Contracts\ToolkitsApi::class);

        $images = $toolkits->imagesOf([['search@1'], ['python-toolkit@1']], [$search, $python]);

        $this->assertSame(['search'], $images[0]->leftOutCommands());

        $forOne = $this->queryCountOf([['search@1', 'python-toolkit@1']], [$search]);
        $forTwo = $this->queryCountOf([['search@1'], ['python-toolkit@1']], [$search, $python]);

        $this->assertSame($forOne, $forTwo);
    }

    /**
     * The digest of the toolkit of the pin, whose build ended with one tool left out.
     */
    private function finishedDigestOf(string $pin): string
    {
        $this->requestBuild([$pin]);

        $build = $this->buildsOf([$pin])->sole();

        $this->claim($build, 'secret');
        $this->probe($build, 1, 'secret', 'search', ProbeStatus::Failed);
        $this->finish($build, 1, 'secret');

        return $build->selection_digest;
    }

    /**
     * How many queries the images of the pins take.
     *
     * @param  list<list<string>>  $pins
     * @param  list<string>  $digests
     * @return int
     */
    private function queryCountOf(array $pins, array $digests): int
    {
        DB::flushQueryLog();

        DB::enableQueryLog();

        $this->domain(Contracts\ToolkitsApi::class)->imagesOf($pins, $digests);

        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }
}
