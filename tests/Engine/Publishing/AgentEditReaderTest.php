<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Publishing\AgentEditReader;
use App\Engine\Publishing\Commands\CreateRemovedText\CreateRemovedTextCommand;
use App\Engine\Publishing\Dto\EditedText;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;

#[EngineTest(AgentEditReader::class)]
final class AgentEditReaderTest extends EngineTestCase
{
    use SeedsAccounts;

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

        $edited = EditedText::from(['text' => 'now', 'authorId' => $user->getKey()]);

        $given = $this->app->make(AgentEditReader::class)->textsGiven(['skills/one' => $edited], static function (string $key) use (&$reads): Option {
            $reads++;

            return new Some($key);
        });

        $this->assertSame(['skills/one' => 'now'], $given);
        $this->assertSame(0, $reads);
    }
}
