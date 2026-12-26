<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Domains\ById;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Models\User;
use Domain\Plugins\Commands\ApprovePluginRelease\ApprovePluginReleaseCommand;
use Domain\Plugins\Commands\CancelPluginCheck\CancelPluginCheckCommand;
use Domain\Plugins\Commands\SwitchPluginOn\SwitchPluginOnCommand;
use Domain\Plugins\Contracts\PluginChecker;
use Domain\Plugins\Data\CheckCoverageData;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Dto\ReportedFinding;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Resources\PluginReleaseResource;
use Domain\Plugins\Support\CodeCommandmentsChecker;
use Domain\Projects\CheckoutSources;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
use Illuminate\Support\Collection;

/**
 * The shipped plugin on for a project, with the copy its checks read and the report of its checker written in the test.
 */
trait RunsPluginChecks
{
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
     * Gives the checker of the journal this report.
     */
    private function checkerReports(CheckReport $report): void
    {
        $checker = $this->createStub(PluginChecker::class);

        $checker->method('key')->willReturn('code-commandments');
        $checker->method('reportOn')->willReturn($report);

        $this->app->instance(CodeCommandmentsChecker::class, $checker);
    }

    /**
     * The shipped plugin switched on by an owner for the project, whose snapshot container prints the text given.
     */
    private function switchedOnPlugin(string $printed): string
    {
        $this->prepareProject($printed);

        return $this->switchOn($this->stageShipped());
    }

    /**
     * Makes the actor the owner of a journal with the project, whose snapshot container prints the text given.
     */
    private function prepareProject(string $printed): void
    {
        $owner = $this->actor();

        User::query()->whereKey($owner->actorId())->update(['is_owner' => true]);

        $projects = $this->createStub(ProjectsApi::class);

        $projects->method('findMany')->willReturnCallback($this->foundAs(...));
        $projects->method('exists')->willReturn(true);
        $projects->method('findFirst')->willReturn(new None());
        $projects->method('findById')->willReturn(new None());

        $this->app->instance(ProjectsApi::class, $projects);

        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('resultWithoutNetwork')->willReturn(new ContainerResult(new Some(0), $printed));

        $this->app->instance(ShortLivedContainerRunner::class, $containers);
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
