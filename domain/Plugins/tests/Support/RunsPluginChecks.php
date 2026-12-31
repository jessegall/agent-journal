<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Docker\Dto\MountSource;
use App\Engine\Domains\ById;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Plugins\Commands\ApprovePluginRelease\ApprovePluginReleaseCommand;
use Domain\Plugins\Commands\CancelPluginCheck\CancelPluginCheckCommand;
use Domain\Plugins\Commands\SwitchPluginOn\SwitchPluginOnCommand;
use Domain\Plugins\Data\CheckCoverageData;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Dto\ReportedFinding;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Resources\PluginReleaseResource;
use Domain\Projects\CheckoutSources;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
use Illuminate\Support\Collection;

/**
 * The line counter on for a project, with the copy its checks read and the report of its scanner written in the test.
 */
trait RunsPluginChecks
{
    use ScansWithImage;
    use StagesPluginReleases;

    private const string PROJECT = '01JPR0JECTAAAAAAAAAAAAAAAA';

    private const string CHECKOUT = '01JCHECKOUTAAAAAAAAAAAAAAA';

    private const string CAPTURED = "head\tabc\nfile\tf00\t3\ta.php\nresult\tcaptured\n";

    /**
     * The report of a check that found nothing.
     */
    private static function passed(): CheckReport
    {
        return new CheckReport(CheckRunState::Passed, [], CheckCoverageData::from([]));
    }

    /**
     * The report of a check with one finding that ended in the state.
     */
    private static function reportWithFinding(CheckRunState $state): CheckReport
    {
        return new CheckReport($state, [new ReportedFinding('line-width', 'a.php', 3)], CheckCoverageData::from([]));
    }

    /**
     * The line counter switched on by an owner for the project, whose snapshot container prints the text given.
     */
    private function switchedOnPlugin(string $printed): string
    {
        $this->prepareProject($printed);

        return $this->switchOn($this->stageLineCounter());
    }

    /**
     * Makes the actor the owner of a journal with the project, whose snapshot container prints the text given.
     */
    private function prepareProject(string $printed): void
    {
        $owner = $this->actingOwner();

        $projects = $this->createStub(ProjectsApi::class);

        $projects->method('findMany')->willReturnCallback($this->foundAs(...));
        $projects->method('exists')->willReturn(true);
        $projects->method('findFirst')->willReturn(new None());
        $projects->method('findById')->willReturn(new None());

        $this->app->instance(ProjectsApi::class, $projects);

        $this->runContainers($printed);
    }

    /**
     * The id of the plugin whose release is approved and switched on for the project.
     */
    private function switchOn(PluginReleaseResource $release): string
    {
        $this->dispatch(new ApprovePluginReleaseCommand($release->pluginId, $release->id, $release->digest));

        $this->dispatch(
            new SwitchPluginOnCommand($release->pluginId, $release->id, self::PROJECT, 0, new Some(self::CHECKOUT)),
        );

        return $release->pluginId;
    }

    /**
     * Stops the search for folders that began when the plugin was switched on, so only the checks of the test are left.
     */
    private function stopFolderSearch(string $pluginId): void
    {
        $search = Plugin::query()->findOrFail($pluginId)->checkRuns()->forFolderSearch()->sole();

        $this->dispatch(new CancelPluginCheckCommand($pluginId, $search->id));
    }

    /**
     * What a find gives: the project, or where the files of its checkout are when that is asked.
     *
     * @param  ProjectFilters  $filters
     * @param  ResultFormat  $format
     * @return Collection<int, mixed>
     */
    private function foundAs(ProjectFilters $filters, ResultFormat $format = new ById()): Collection
    {
        if ($format instanceof CheckoutSources) {
            return new Collection([MountSource::of('journal-project-checkout')]);
        }

        return new Collection([$this->createStub(ProjectContract::class)]);
    }
}
