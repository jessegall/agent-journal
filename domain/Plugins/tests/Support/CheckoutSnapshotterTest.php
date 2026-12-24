<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Plugins\Dto\CheckRange;
use Domain\Plugins\Enums\SnapshotResult;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Support\CheckoutSnapshotter;
use Domain\Projects\Contracts\ProjectsApi;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(CheckoutSnapshotter::class)]
final class CheckoutSnapshotterTest extends EngineTestCase
{
    public function test_a_captured_copy_names_its_head_changes_and_files_and_a_changing_one_none(): void
    {
        $this->checkoutFound();
        $this->containerPrints(0, "head\tabc\nchange\tM \tedited.php\nfile\tf00\t3\tedited.php\n"
            ."denied\tprivate\t.env\nresult\tcaptured\n");

        $snapshot = $this->app->make(CheckoutSnapshotter::class)->snapshotOf('project', 'checkout', CheckRange::whole());

        $this->assertTrue($snapshot->isCaptured());
        $this->assertSame('abc', $snapshot->head);
        $this->assertSame(['M  edited.php'], $snapshot->changes);
        $this->assertSame(['edited.php' => 'f00'], $snapshot->files);
        $this->assertSame(['.env' => 'private'], $snapshot->denied);
        $this->assertStringStartsWith('sha256:', $snapshot->digest());

        $this->containerPrints(0, "head\tabc\nfile\tf00\t3\tedited.php\nresult\tchanging\n");

        $changing = $this->app->make(CheckoutSnapshotter::class)->snapshotOf('project', 'checkout', CheckRange::whole());

        $this->assertSame(SnapshotResult::Changing, $changing->result);
        $this->assertSame([], $changing->files);
    }

    public function test_a_container_that_fails_gives_an_unavailable_snapshot_and_a_wrong_checkout_is_refused(): void
    {
        $this->checkoutFound();
        $this->containerPrints(1, "head\tabc\nresult\tcaptured\n");

        $snapshot = $this->app->make(CheckoutSnapshotter::class)->snapshotOf('project', 'checkout', CheckRange::whole());

        $this->assertSame(SnapshotResult::Unavailable, $snapshot->result);

        $projects = $this->createStub(ProjectsApi::class);
        $projects->method('checkoutSourceOf')->willReturn(None::create());
        $this->app->instance(ProjectsApi::class, $projects);

        $this->assertThrows(
            fn () => $this->app->make(CheckoutSnapshotter::class)->snapshotOf('project', 'elsewhere', CheckRange::whole()),
            PluginRefused::class,
        );
    }

    private function checkoutFound(): void
    {
        $projects = $this->createStub(ProjectsApi::class);
        $projects->method('checkoutSourceOf')->willReturn(new Some(MountSource::of('journal-project-checkout')));
        $this->app->instance(ProjectsApi::class, $projects);
    }

    private function containerPrints(int $exitCode, string $output): void
    {
        $containers = $this->createStub(ShortLivedContainerRunner::class);
        $containers->method('resultWithoutNetwork')->willReturn(new ContainerResult(new Some($exitCode), $output));
        $this->app->instance(ShortLivedContainerRunner::class, $containers);
    }
}
