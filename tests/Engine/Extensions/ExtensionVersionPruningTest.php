<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Commands\HandOverExtensionFiles\HandOverExtensionFilesCommand;
use App\Engine\Extensions\Commands\InstallExtension\InstallExtensionCommand;
use App\Engine\Extensions\Commands\KeepExtensionVersion\KeepExtensionVersionCommand;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Dto\CreateExtensionData;
use App\Engine\Extensions\Dto\CreateExtensionVersionData;
use App\Engine\Extensions\ExtensionFiles;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Pruning\RecordPruner;
use Carbon\CarbonImmutable;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(ExtensionVersion::class)]
final class ExtensionVersionPruningTest extends EngineTestCase
{
    use HandsOverExtensions;
    use WritesUpdaterReports;

    public function test_old_looks_go_after_a_day_but_for_the_newest_and_a_fresh_one_stays(): void
    {
        foreach (['v1', 'v2', 'v3'] as $version) {
            $this->keep($version);
            $this->travel(1)->minutes();
        }

        $this->travel(2)->days();
        $this->keep('v4');

        $this->app->make(RecordPruner::class)();

        $this->assertSame(['v3', 'v4'], ExtensionVersion::query()->orderBy('version')->pluck('version')->all());
    }

    public function test_an_old_preview_that_was_approved_stays_and_can_be_handed_over(): void
    {
        $this->reportFolder();
        $approved = $this->keep('v1');
        $this->travel(1)->minutes();
        $this->keep('v2');
        $this->travel(2)->days();
        $this->actingOwner();

        $this->dispatch(new InstallExtensionCommand($approved));
        $this->app->make(RecordPruner::class)();

        $this->dispatch(new HandOverExtensionFilesCommand($approved, CarbonImmutable::now()));
        $this->assertNotNull(ExtensionVersion::query()->find($approved)?->used_at);
    }

    public function test_the_installed_version_stays_after_three_upgrades_that_failed(): void
    {
        $this->reportFolder();
        $this->actingOwner();
        $installed = $this->keep('v1');
        $this->installVersion($installed);

        foreach (['v2', 'v3', 'v4', 'v5'] as $version) {
            $this->travel(1)->minutes();
            $this->handOverVersion($this->keep($version));
        }

        $this->travel(2)->days();
        $this->app->make(RecordPruner::class)();

        $this->assertSame(['v1', 'v3', 'v4', 'v5'], ExtensionVersion::query()->orderBy('version')->pluck('version')->all());
    }

    private function keep(string $version): string
    {
        return $this->dispatch(new KeepExtensionVersionCommand(
            new CreateExtensionData('acme/box-labels', 'box-labels', 'https://github.com/acme/box-labels', '01hzzzzzzzzzzzzzzzzzzzzzzz'),
            new CreateExtensionVersionData(str_repeat('a', 40), $version, "digest-{$version}", ExtensionFiles::pack([]), new ExtensionFacts()),
        ))->id;
    }
}
