<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Toolkits\Commands\SaveCustomTool\SaveCustomToolCommand;
use Domain\Toolkits\Data\CustomToolData;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Resources\ToolkitImageResource;
use Domain\Toolkits\Support\UnapprovedLinesReader;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(UnapprovedLinesReader::class)]
final class UnapprovedLinesReaderTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsToolkitImages;

    private ToolkitImageResource $image;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        $this->image = $this->createImage('Infra');

        $this->save('RUN true');
        $this->save('RUN apt-get install -y rsync', 'rsync-toolkit');
    }

    public function test_a_later_version_nobody_is_recorded_for_needs_a_yes_only_where_it_was_never_built(): void
    {
        $step = $this->step();

        $this->assertSame([], $this->reader()->read([$step]));

        $this->forgetWriters();

        $this->assertSame([$step], $this->reader()->read([$step]));
        $this->assertSame([], $this->reader()->readKnown([$step]));
    }

    public function test_a_step_that_is_not_saved_needs_a_yes(): void
    {
        $step = $this->step();

        $this->forgetSteps();

        $this->assertSame([$step], $this->reader()->read([$step]));
        $this->assertSame([], $this->reader()->readKnown([$step]));
    }

    private function save(string $lines, string ...$toolkit): void
    {
        $this->dispatch(new SaveCustomToolCommand($this->image->id, CustomToolData::new('rsync', $lines, 'true', ...$toolkit)));
    }

    private function step(): FrozenEntryData
    {
        return ToolkitEntry::query()->withKeys(['rsync-install'])->sole()->frozen();
    }

    private function reader(): UnapprovedLinesReader
    {
        return $this->app->make(UnapprovedLinesReader::class);
    }

    #[WritesRecords('revisions as a version before writers were recorded kept them, which no command can make')]
    private function forgetWriters(): void
    {
        ToolkitEntry::query()->withKeys(['rsync-install'])->sole()->revisions()->update(['actor_id' => null]);
    }

    #[WritesRecords('a step that a manifest holds and the catalogue does not, which no command can make')]
    private function forgetSteps(): void
    {
        ToolkitEntry::query()->withKeys(['rsync-install'])->delete();
    }
}
