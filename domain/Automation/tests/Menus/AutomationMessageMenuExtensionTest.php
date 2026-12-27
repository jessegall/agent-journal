<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Menus;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use Domain\Automation\Commands\CreateAutomationDraft\CreateAutomationDraftCommand;
use Domain\Automation\Enums\TriggerType;
use Domain\Automation\Http\Menus\AutomationMessageMenuExtension;
use Domain\Chat\Http\Menus\MessageMenu;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AutomationMessageMenuExtension::class)]
final class AutomationMessageMenuExtensionTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_writer_can_draft_from_words_of_a_message_without_its_quote(): void
    {
        $writer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$writer]);
        $message = $inboxes->send($chat->id, "> Quoted message\n\nBlocked again");

        $groups = array_column($this->open($message->id, $writer)->get()->toArray()['groups'], 'items', 'key');

        $this->assertSame(
            [
                'fields' => [
                    'trigger' => [
                        'type' => TriggerType::Said,
                        'phrase' => 'Blocked again',
                        'actorId' => $writer->actorId(),
                    ],
                ],
                'place' => "inbox:{$chat->id}",
                'createHref' => ReaderActionAddress::withoutRecord(CreateAutomationDraftCommand::class),
                'type' => 'automation.automate-message',
            ],
            $groups['automation'][0]['action'],
        );

        $quoted = $inboxes->send($chat->id, '> Quoted message');
        $quotedGroups = $this->open($quoted->id, $writer)->get()->toArray()['groups'];
        $reader = $this->newActor();

        $this->dispatch(new AddInboxMemberCommand($chat->id, $reader->actorId(), InboxAccess::Read));

        $readerMenu = $this->asActor($reader, fn (): MenuData => $this->open($message->id, $reader)->get());
        $readerGroups = $readerMenu->toArray()['groups'];

        $this->assertNotContains('automation', array_column($quotedGroups, 'key'));
        $this->assertNotContains('automation', array_column($readerGroups, 'key'));
    }

    /**
     * The menu of the message, as the actor opens it.
     *
     * @param  string  $messageId
     * @param  Actor  $actor
     * @return Option<MenuData>
     */
    private function open(string $messageId, Actor $actor): Option
    {
        $request = new MenuRequest(MessageMenu::KEY, $messageId, $actor);

        return $this->app->make(ContextMenuRegistry::class)->open($request);
    }
}
