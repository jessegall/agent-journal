<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Enums\ExtensionStatus;
use App\Engine\Extensions\Dto\ExtensionStanding;
use App\Engine\Extensions\ExtensionStatusReader;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Updates\Contracts\UpdateFolder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(ExtensionStatusReader::class)]
final class ExtensionStatusReaderTest extends EngineTestCase
{
    use SeedsExtensions;
    use WritesUpdaterReports;

    public function test_one_only_looked_at_is_not_installed(): void
    {
        $this->keptVersion('box-labels');

        $this->assertSame([ExtensionStatus::NotInstalled], $this->statuses());
    }

    public function test_one_the_list_holds_is_on_unless_the_build_left_it_out(): void
    {
        $on = $this->keptVersion('box-labels');
        $out = $this->keptVersion('old-plan');

        $this->installsList([
            'box-labels' => $on,
            'old-plan' => $out,
        ], leftOut: ['old-plan']);

        $this->assertSame([ExtensionStatus::On, ExtensionStatus::LeftOut], $this->statuses());
    }

    #[TestWith(['fetch', 'running', ExtensionStatus::Installing])]
    #[TestWith(['build', 'failed', ExtensionStatus::CouldntInstall])]
    public function test_the_run_of_the_updater_says_how_an_install_goes(
        string $step,
        string $result,
        ExtensionStatus $expected,
    ): void {
        $version = $this->keptVersion('box-labels');

        $this->writeRun($version->id, $step, $result);

        $this->assertSame([$expected], $this->statuses());
    }

    public function test_an_install_the_user_stopped_leaves_the_extension_as_it_was(): void
    {
        $version = $this->keptVersion('box-labels');

        $this->writeRun($version->id, 'build', 'failed', "reason=stopped\nback=yes");

        $this->assertSame([ExtensionStatus::NotInstalled], $this->statuses());
    }

    public function test_an_install_requested_and_not_taken_yet_is_installing(): void
    {
        $version = $this->keptVersion('box-labels');

        $this->writeReport('taken-extension-request', 'install '.Str::lower($version->id).' '.time());

        $this->assertSame([ExtensionStatus::Installing], $this->statuses());
    }

    public function test_a_run_for_an_extension_is_no_update_of_the_journal(): void
    {
        $version = $this->keptVersion('box-labels');

        $this->writeRun($version->id, 'build', 'running');

        $status = $this->app->make(UpdateFolder::class)->status();
        $now = CarbonImmutable::now();

        $this->assertTrue($status->isUpdating($now));
        $this->assertFalse($status->isHoldingWork($now));
        $this->assertTrue($status->barStatus($now)->isEmpty());
    }

    /**
     * Reports a run of the updater for the version.
     */
    private function writeRun(string $versionId, string $step, string $result, string $more = ''): void
    {
        $id = Str::lower($versionId);
        $running = $result === 'running' ? 'yes' : 'no';
        $now = time();

        $this->writeReport(
            'status',
            "change=install\nid={$id}\nrunning={$running}\nresult={$result}\nstep={$step}\nbeat={$now}\n{$more}\n",
        );
    }

    /**
     * The status of every extension, in the order they were kept.
     *
     * @return list<ExtensionStatus>
     */
    private function statuses(): array
    {
        $extensions = Extension::query()->orderBy('id')->get();

        $reader = $this->app->make(ExtensionStatusReader::class);
        $standings = $reader->standingsOf($extensions, $reader->now());

        return array_values(array_map(static fn (ExtensionStanding $found): ExtensionStatus => $found->status, $standings));
    }
}
