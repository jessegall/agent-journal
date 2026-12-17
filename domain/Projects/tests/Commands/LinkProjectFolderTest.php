<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\LinkProjectFolder\LinkProjectFolderCommand;
use Domain\Projects\Enums\ProjectLinkStatus;
use Domain\Projects\Events\ProjectLinkUpdated;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Tests\Support\SeedsLinks;

#[CommandTest(LinkProjectFolderCommand::class)]
final class LinkProjectFolderTest extends EngineTestCase
{
    use SeedsLinks;

    public function test_a_report_links_the_folder_and_gives_it_a_key(): void
    {
        [$project, $code] = $this->waitingProject($this->actor());

        $this->recordEvents();

        $this->sendReport($project, $code);

        $link = $this->linkOf($project);

        $this->assertSame(ProjectLinkStatus::Linked, $link->status);

        $this->assertSame([
            'laptop',
            '/Users/someone/journal',
        ], [
            $link->machine->get(),
            $link->folder->get(),
        ]);

        $this->assertTrue($link->key()->isDefined());
        $this->assertRaised(ProjectLinkUpdated::class);
    }

    public function test_a_second_report_with_the_same_code_is_refused(): void
    {
        [$project, $code] = $this->waitingProject($this->actor());

        $this->sendReport($project, $code);

        $this->expectExceptionObject(ProjectRefused::linkCodeRefused());

        $this->sendReport($project, $code, '/Users/someone/other');
    }

    public function test_a_wrong_code_is_refused(): void
    {
        [$project] = $this->waitingProject($this->actor());

        $this->expectException(ProjectRefused::class);

        $this->sendReport($project, str_repeat('0', 64));
    }

    public function test_a_code_that_ran_out_is_refused(): void
    {
        [$project, $code] = $this->waitingProject($this->actor());

        $this->travel(11)->minutes();

        $this->expectException(ProjectRefused::class);

        $this->sendReport($project, $code);
    }
}
