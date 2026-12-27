<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Scripts\Broadcasts\ScriptPageOpened;
use Domain\Scripts\Commands\OpenScriptPage\OpenScriptPageCommand;
use Domain\Scripts\Data\OpenScriptPageData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OpenScriptPageCommand::class)]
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

    public function test_a_page_stays_where_it_is_when_the_work_of_the_script_is_undone(): void
    {
        Event::fake([ScriptPageOpened::class]);

        $this->actor();

        $this->assertThrows(fn () => DB::transaction(function (): never {
            $this->dispatch(new OpenScriptPageCommand(OpenScriptPageData::new(self::ADDRESS)));

            throw new RuntimeException('undone');
        }), RuntimeException::class);

        Event::assertNotDispatched(ScriptPageOpened::class);
    }

    public function test_the_address_goes_to_the_pages_of_who_acts_and_of_nobody_else(): void
    {
        Event::fake([ScriptPageOpened::class]);

        $this->actor();

        $other = $this->newActor();

        $this->asActor(
            $other,
            fn () => $this->dispatch(new OpenScriptPageCommand(OpenScriptPageData::new(self::ADDRESS))),
        );

        Event::assertDispatchedTimes(ScriptPageOpened::class, 1);

        Event::assertDispatched(
            ScriptPageOpened::class,
            static fn (ScriptPageOpened $opened): bool => $opened->userId === $other->actorId(),
        );
    }
}
