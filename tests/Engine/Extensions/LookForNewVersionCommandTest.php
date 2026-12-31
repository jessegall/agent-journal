<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Commands\LookForNewVersion\LookForNewVersionCommand;
use App\Engine\Extensions\Jobs\LookForNewVersion;
use App\Engine\Extensions\Models\Extension;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LookForNewVersionCommand::class)]
final class LookForNewVersionCommandTest extends EngineTestCase
{
    use LooksAtInstalledExtensions;

    public function test_the_press_asks_the_repository_only_from_the_queue(): void
    {
        $this->actingOwner();
        $this->keptVersion('box-labels');
        $extension = Extension::query()->sole();
        $this->repositoryStandsAt(str_repeat('b', 40));
        Queue::fake([LookForNewVersion::class]);

        $this->press($extension);

        $this->assertSame([], $this->asked);
        Queue::assertPushed(LookForNewVersion::class, 1);
    }

    /**
     * @param  array<string, string>  $tags
     */
    #[TestWith([[], 'bbbbbbb', 'b'])]
    #[TestWith([['v1.2.0' => 'c', 'v2.0.0-beta' => 'd'], 'v1.2.0', 'c'])]
    #[TestWith([['v0.9.0' => 'c'], '1.0.0', 'a'])]
    public function test_the_newest_is_the_highest_release_or_else_the_commit_of_the_default_branch(
        array $tags,
        string $version,
        string $commit,
    ): void {
        [$extension] = $this->installed(['box-labels']);
        $this->repositoryStandsAt(
            str_repeat('b', 40),
            array_map(static fn (string $letter): string => str_repeat($letter, 40), $tags),
        );

        $this->look($extension);

        $found = $extension->fresh();

        $this->assertSame($version, $found->newest_version->get());
        $this->assertSame(str_repeat($commit, 40), $found->newest_commit->get());
        $this->assertSame([['ref' => 'HEAD', 'repository' => 'https://github.com/acme/box-labels.git']], $this->asked);
    }

    public function test_a_repository_that_does_not_answer_says_so_after_a_press(): void
    {
        [$extension] = $this->installed(['box-labels']);
        $this->repositoryStandsAt('');

        $this->look($extension);

        $this->assertTrue($extension->fresh()->newest_unreachable);
    }

    private function press(Extension $extension): void
    {
        $this->dispatch(new LookForNewVersionCommand($extension->id));
    }

    private function look(Extension $extension): void
    {
        Queue::fake([LookForNewVersion::class]);

        $this->press($extension);

        foreach (Queue::pushed(LookForNewVersion::class) as $job) {
            $this->app->make(Dispatcher::class)->dispatchSync($job);
        }
    }
}
