<?php

declare(strict_types=1);

namespace Tests\Http\Menus;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Core\Inboxes\Commands\HideInbox\HideInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(RecordMenu::class)]
final class RecordMenuTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_a_document_gives_its_own_actions_and_delete_last(): void
    {
        $actor = $this->actor();

        $document = $this->dispatch(
            new CreateDocumentCommand(
                CreateDocumentData::new(title: 'Plan', abstract: 'What we do next.', body: '# Plan'),
            ),
        );

        $menu = $this->open("document:{$document->id}", $actor)->get();
        $groups = $menu->toArray()['groups'];

        $labels = array_column(array_merge(...array_column($groups, 'items')), 'label');

        $this->assertContains(__('documents.actions.download'), $labels);
        $this->assertSame(MenuGroupData::DELETE, array_last($groups)['key']);
    }

    public function test_an_inbox_its_member_hid_still_gives_its_menu(): void
    {
        $actor = $this->actor();
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Notes', members: [$actor]);

        $this->dispatch(new HideInboxCommand($inbox->id));

        $this->assertTrue($this->open("inbox:{$inbox->id}", $actor)->isDefined());
    }

    public function test_an_inbox_of_others_gives_its_menu_and_a_record_that_is_gone_none(): void
    {
        $member = $this->actor();
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Notes', members: [$member]);
        $stranger = $this->newActor();

        $this->assertTrue($this->open("inbox:{$inbox->id}", $stranger)->isDefined());
        $this->assertTrue($this->open('no-reference', $member)->isEmpty());
        $this->assertTrue($this->open('planet:01jd8x0g9m3qz6v4k2t7r5w1ca', $member)->isEmpty());
        $this->assertTrue($this->open('inbox:01jd8x0g9m3qz6v4k2t7r5w1ca', $member)->isEmpty());
    }

    public function test_a_profile_the_journal_uses_itself_gives_no_menu(): void
    {
        $actor = $this->actor();

        $hidden = $this->hiddenProfile('editor');
        $offered = $this->profile();

        $this->assertTrue($this->open("profile:{$hidden->id}", $actor)->isEmpty());
        $this->assertTrue($this->open("profile:{$offered->id}", $actor)->isDefined());
    }

    /**
     * The record menu of the subject, as the actor opens it.
     *
     * @param  string  $subject
     * @param  Actor  $actor
     * @return Option<MenuData>
     */
    private function open(string $subject, Actor $actor): Option
    {
        $request = new MenuRequest(RecordMenu::KEY, $subject, $actor);

        return $this->app->make(ContextMenuRegistry::class)->open($request);
    }
}
