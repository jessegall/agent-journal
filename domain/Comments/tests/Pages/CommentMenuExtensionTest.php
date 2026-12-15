<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Pages;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Comments\CommentsApi;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Http\CommentForm;
use Domain\Comments\Http\Menus\CommentMenuExtension;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\DocumentsApi;

#[Tests(CommentMenuExtension::class)]
final class CommentMenuExtensionTest extends EngineTestCase
{
    private const string COMMENT = 'Agreed.';

    public function test_a_record_offers_comment_once_before_delete_in_its_menu_and_its_reader(): void
    {
        $actor = $this->actor();
        $document = $this->document();

        $menuKeys = $this->groupKeysOf("document:{$document->id}");
        $readerKeys = array_column($this->get("/documents/{$document->id}")->inertiaProps('reader.menu.groups'), 'key');

        foreach ([
            $menuKeys,
            $readerKeys,
        ] as $keys) {
            $this->assertSame([CommentForm::DIALOG], array_values(array_intersect($keys, [CommentForm::DIALOG])));
            $this->assertSame(MenuGroupData::DELETE, array_last($keys));
        }
    }

    public function test_the_comment_form_of_a_record_comments_on_it_when_sent(): void
    {
        $this->actor();

        $document = $this->document();
        $subject = "document:{$document->id}";
        $request = MenuRequest::from(['key' => RecordMenu::KEY, 'subject' => $subject, 'actor' => $this->actor()]);
        $menu = $this->app->make(ContextMenuRegistry::class)->open($request)->get();
        $form = array_find($menu->forms, static fn ($found): bool => $found->dialog === CommentForm::DIALOG);

        $this->from('/documents')->post($form->url, ['text' => self::COMMENT])->assertRedirect('/documents');

        $this->assertDatabaseHas('comments', [
            'record' => $subject,
            'text' => self::COMMENT,
        ]);
    }

    public function test_a_comment_offers_no_comment_on_itself(): void
    {
        $this->actor();

        $document = $this->document();

        $comment = $this->domain(CommentsApi::class)->create(CreateCommentData::from([
            'text' => 'Looks good',
            'record' => "document:{$document->id}",
        ]));

        $this->assertNotContains(CommentForm::DIALOG, $this->groupKeysOf("comment:{$comment->id}"));
    }

    public function test_with_comments_switched_off_no_menu_offers_comment(): void
    {
        $this->actor();

        $document = $this->document();

        config(['journal.domains' => array_values(array_diff(config('journal.domains'), [CommentsDomain::class]))]);

        $this->app->forgetInstance(DomainRegistry::class);

        $this->assertNotContains(CommentForm::DIALOG, $this->groupKeysOf("document:{$document->id}"));
    }

    /**
     * The keys of the groups of the record's menu, as the signed-in actor opens it.
     *
     * @param  string  $subject
     * @return list<string>
     */
    private function groupKeysOf(string $subject): array
    {
        $request = MenuRequest::from(['key' => RecordMenu::KEY, 'subject' => $subject, 'actor' => $this->actor()]);

        return array_column($this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray()['groups'], 'key');
    }

    /**
     * A document to open the menu of.
     */
    private function document(): object
    {
        return $this->domain(DocumentsApi::class)->create(CreateDocumentData::from([
            'title' => 'Plan',
            'abstract' => 'What we do next.',
            'body' => '# Plan',
        ]));
    }
}
