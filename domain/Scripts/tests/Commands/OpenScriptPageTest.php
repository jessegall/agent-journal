<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Engine\Bus\Exceptions\ActorTypeRefused;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Scripts\Broadcasts\ScriptPageOpened;
use Domain\Scripts\Commands\OpenScriptPage\OpenScriptPageCommand;
use Domain\Scripts\Data\OpenScriptPageData;
use Illuminate\Support\Facades\Event;

#[CommandTest(OpenScriptPageCommand::class)]
final class OpenScriptPageTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string ADDRESS = '/chats/01JINBOXAAAAAAAAAAAAAAAAAA';

    public function test_the_page_the_user_has_open_is_sent_the_address(): void
    {
        Event::fake([ScriptPageOpened::class]);

        $user = $this->actor();

        $this->dispatch(new OpenScriptPageCommand(OpenScriptPageData::new(self::ADDRESS)));

        Event::assertDispatched(ScriptPageOpened::class, fn (
            ScriptPageOpened $opened,
        ): bool => $opened->userId === $user->actorId()
            && $opened->address === self::ADDRESS);
    }

    public function test_an_agent_cannot_open_a_page(): void
    {
        $this->actor();

        $agentId = $this->agentOn($this->codexAccount('Pages'))->actorId;
        $command = new OpenScriptPageCommand(OpenScriptPageData::new(self::ADDRESS));

        $this->assertThrows(
            fn () => $this->asActor($agentId, fn () => $this->dispatch($command)),
            ActorTypeRefused::class,
        );
    }
}
