<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Jobs\LookForDueVersion;
use Illuminate\Contracts\Bus\Dispatcher;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LookForDueVersion::class)]
final class LookForDueVersionTest extends EngineTestCase
{
    use LooksAtInstalledExtensions;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        config(['journal.updates.host_updater' => true]);
    }

    public function test_a_round_asks_one_repository_and_none_again_within_six_hours(): void
    {
        $this->installed(['box-labels', 'zulu']);
        $this->repositoryStandsAt(str_repeat('b', 40));

        $this->round();
        $this->assertCount(1, $this->asked);

        $this->round();
        $this->round();
        $this->assertCount(2, $this->asked);

        $this->travel(7)->hours();
        $this->round();

        $this->assertCount(3, $this->asked);
    }

    public function test_one_that_does_not_answer_stays_quiet_is_asked_again_and_holds_up_no_other(): void
    {
        [$first, $second] = $this->installed(['box-labels', 'zulu']);
        $this->repositoryStandsAt('');

        $this->round();
        $this->travel(1)->minutes();
        $this->round();
        $this->travel(1)->minutes();
        $this->round();

        $this->assertSame(
            ['box-labels', 'zulu', 'box-labels'],
            array_map(static fn (array $asked): string => basename($asked['repository'], '.git'), $this->asked),
        );
        $this->assertFalse($first->fresh()->newest_unreachable);
        $this->assertFalse($second->fresh()->newest_unreachable);
    }

    private function round(): void
    {
        $this->app->make(Dispatcher::class)->dispatchSync(new LookForDueVersion());
    }
}
