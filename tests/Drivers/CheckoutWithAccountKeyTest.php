<?php

declare(strict_types=1);

namespace Tests\Drivers;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Tests\Support\PreparesCheckouts;
use Domain\Projects\Tests\Support\SeedsLinks;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PrepareProjectCheckout::class)]
final class CheckoutWithAccountKeyTest extends EngineTestCase
{
    use PreparesCheckouts;
    use SeedsAccounts;
    use SeedsLinks;
    use SeedsStorage;

    public function test_a_worktree_of_the_repository_the_journal_keeps_starts_from_its_newest_commit(): void
    {
        $docker = $this->agentsDocker();
        $project = $this->clonedProject();

        Bus::fake([PrepareProjectCheckout::class]);

        $checkout = $this->asActor(
            $this->agentActor(),
            fn (): ProjectCheckout => $this->createCheckoutFor($project, FolderMode::Worktree),
        );

        $before = count($docker->startedContainers);

        $docker->output = 'commit '.self::COMMIT."\nbranch version-6\n";

        $this->runJob($project, $checkout);

        [$read, $fetched, $newest, $added] = array_slice($docker->startedContainers, $before);

        $this->assertSame(['read', 'fetch', 'newest'], self::modesOf([$read, $fetched, $newest]));

        // Only the container that works in a repository of its own has the key, and there the project is only read.
        $this->assertTrue($fetched->environment->has('GIT_CONFIG_COUNT'));
        $this->assertTrue($fetched->mounts[0]->isReadOnly);
        $this->assertSame(['journal'], array_keys($fetched->hosts));
        $this->assertSame('https://github.com/octo-test/atlas.git', $fetched->environment->valueOf('REMOTE')->get());

        foreach ([$read, $newest, $added] as $inProject) {
            $this->assertFalse($inProject->environment->has('GIT_CONFIG_COUNT'));
            $this->assertSame([], $inProject->hosts);
        }

        $this->assertFalse($newest->mounts[0]->isReadOnly);
        $this->assertSame(self::COMMIT, $added->environment->valueOf('BASE')->get());
    }
}
