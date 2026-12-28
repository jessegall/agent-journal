<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Publishing\AgentEditReader;
use App\Engine\Publishing\Commands\CreateRemovedText\CreateRemovedTextCommand;
use App\Engine\Publishing\Dto\EditedText;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentEditReader::class)]
final class AgentEditReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;

    public function test_an_agent_who_wrote_many_texts_is_read_once_however_many_it_wrote(): void
    {
        $agent = $this->agentActor();

        $this->asActor($agent, fn () => $this->dispatch(CreateRemovedTextCommand::ofKey('skills/removed')));

        $current = [];

        foreach (['skills/one', 'skills/two', 'skills/three'] as $key) {
            $current[$key] = new EditedText("now {$key}", new Some($agent->actorId()));
        }

        $given = [];

        // A request begins without the actors that were read before it.
        $this->app->forgetScopedInstances();

        $actorReads = $this->queriesOn('actors', function () use ($current, &$given): void {
            $given = $this->app->make(AgentEditReader::class)->textsGiven(
                $current,
                static fn (string $key): Option => new Some("published {$key}"),
            );
        });

        $this->assertCount(1, $actorReads);
        $this->assertSame(
            [
                'skills/one' => 'published skills/one',
                'skills/two' => 'published skills/two',
                'skills/three' => 'published skills/three',
                'skills/removed' => 'published skills/removed',
            ],
            $given,
        );
    }

    public function test_an_agent_removal_gives_the_published_text_unless_a_later_user_removal_follows(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        $this->asActor($agent, fn () => $this->dispatch(CreateRemovedTextCommand::ofKey('skills/one')));
        $this->asActor($agent, fn () => $this->dispatch(CreateRemovedTextCommand::ofKey('skills/two')));
        $this->asActor($user, fn () => $this->dispatch(CreateRemovedTextCommand::ofKey('skills/two')));

        $given = $this->app->make(AgentEditReader::class)->textsGiven([], static fn (string $key): Option => new Some("published {$key}"));

        $this->assertSame(['skills/one'], array_keys($given));
    }

    public function test_a_text_a_user_wrote_is_given_without_reading_the_published_one(): void
    {
        $user = $this->actor();
        $reads = 0;

        $edited = new EditedText('now', new Some($user->actorId()));

        $given = $this->app->make(AgentEditReader::class)->textsGiven(['skills/one' => $edited], static function (string $key) use (&$reads): Option {
            $reads++;

            return new Some($key);
        });

        $this->assertSame(['skills/one' => 'now'], $given);
        $this->assertSame(0, $reads);
    }
}
