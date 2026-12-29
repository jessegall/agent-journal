<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Commands\KeepExtensionVersion\KeepExtensionVersionCommand;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Dto\CreateExtensionData;
use App\Engine\Extensions\Dto\CreateExtensionVersionData;
use App\Engine\Extensions\ExtensionFiles;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Pruning\RecordPruner;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ExtensionVersion::class)]
final class ExtensionVersionPruningTest extends EngineTestCase
{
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

    private function keep(string $version): void
    {
        $this->dispatch(new KeepExtensionVersionCommand(
            new CreateExtensionData('acme/box-labels', 'box-labels', 'https://github.com/acme/box-labels', $this->actor()->actorId()),
            new CreateExtensionVersionData(str_repeat('a', 40), $version, "digest-{$version}", ExtensionFiles::pack([]), new ExtensionFacts()),
        ));
    }
}
