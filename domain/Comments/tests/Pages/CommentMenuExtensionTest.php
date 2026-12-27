<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Pages;

use App\Http\Data\DialogReferenceData;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Http\CommentForm;
use Domain\Comments\Http\Menus\CommentMenuExtension;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsBookmarks;

#[TestSubject(CommentMenuExtension::class)]
final class CommentMenuExtensionTest extends EngineTestCase
{
    use SeedsBookmarks;

    private const string COMMENT = 'Agreed.';

    public function test_a_record_leads_with_comment_in_its_menu(): void
    {
        $this->actor();

        $bookmark = $this->bookmark();

        $groups = $this->groupsOf("bookmark:{$bookmark->id}");
        $leading = array_find($groups, static fn (array $group): bool => $group['key'] === MenuGroupData::LEADING);

        $dialogs = array_column(
            array_column(array_column(array_column($leading['items'], 'action'), 'page'), 'dialog'),
            'key',
        );

        $this->assertSame(DialogReferenceData::to(CommentForm::class)->key, array_last($dialogs));
    }

    public function test_the_comment_form_of_a_record_comments_on_it_when_sent(): void
    {
        $this->actor();

        $bookmark = $this->bookmark();
        $subject = "bookmark:{$bookmark->id}";
        $request = new MenuRequest(RecordMenu::KEY, $subject, $this->actor());
        $menu = $this->app->make(ContextMenuRegistry::class)->open($request)->get();

        $form = array_find(
            $menu->forms,
            static fn ($found): bool => $found->dialog->key === DialogReferenceData::to(CommentForm::class)->key,
        );

        $this->from('/bookmarks')->post($form->url, ['text' => self::COMMENT])->assertRedirect('/bookmarks');

        $this->assertDatabaseHas('comments', [
            'record' => $subject,
            'text' => self::COMMENT,
        ]);
    }

    public function test_a_comment_offers_no_comment_on_itself(): void
    {
        $this->actor();

        $bookmark = $this->bookmark();

        $comment = $this->dispatch(
            new CreateCommentCommand(CreateCommentData::new(text: 'Looks good', record: "bookmark:{$bookmark->id}")),
        );

        $needle = DialogReferenceData::to(CommentForm::class)->key;
        $haystack = $this->groupKeysOf("comment:{$comment->id}");

        $this->assertNotContains(
            $needle,
            $haystack,
        );
    }

    public function test_with_comments_switched_off_no_menu_offers_comment(): void
    {
        $this->actor();

        $bookmark = $this->bookmark();

        config(['journal.domains' => array_values(array_diff(config('journal.domains'), [CommentsDomain::class]))]);

        $this->restartDomains();

        $needle = DialogReferenceData::to(CommentForm::class)->key;
        $haystack = $this->groupKeysOf("bookmark:{$bookmark->id}");

        $this->assertNotContains(
            $needle,
            $haystack,
        );
    }

    /**
     * The keys of the groups of the record's menu, as the signed-in actor opens it.
     *
     * @param  string  $subject
     * @return list<string>
     */
    private function groupKeysOf(string $subject): array
    {
        return array_column($this->groupsOf($subject), 'key');
    }

    /**
     * The groups of the record's menu, as the signed-in actor opens it.
     *
     * @param  string  $subject
     * @return list<array<string, mixed>>
     */
    private function groupsOf(string $subject): array
    {
        $request = new MenuRequest(RecordMenu::KEY, $subject, $this->current()->actor());

        return $this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray()['groups'];
    }
}
