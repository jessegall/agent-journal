<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Pages;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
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
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Domain\Rules\Data\CreateRuleData;

#[Tests(CommentMenuExtension::class)]
final class CommentMenuExtensionTest extends EngineTestCase
{
    /**
     * The comment.
     */
    private const string COMMENT = 'Agreed.';

    public function test_a_document_leads_with_comment_after_its_main_action_in_its_menu_and_its_reader(): void
    {
        $this->actor();

        $document = $this->document();

        $menuGroups = $this->groupsOf("document:{$document->id}");
        $readerGroups = $this->get("/documents/{$document->id}")->inertiaProps('reader.menu.groups');

        foreach ([$menuGroups, $readerGroups] as $groups) {
            $leading = array_find($groups, static fn (array $group): bool => $group['key'] === MenuGroupData::LEADING);

            $dialogs = array_column(
                array_column(array_column(array_column($leading['items'], 'action'), 'page'), 'dialog'),
                'key',
            );

            $this->assertSame(DialogReferenceData::to(CommentForm::class)->key, array_last($dialogs));
            $this->assertSame(MenuGroupData::DELETE, array_last($groups)['key']);
        }
    }

    public function test_a_rule_offers_comment_in_a_group_of_its_own(): void
    {
        $this->actor();

        $rule = $this->dispatch(new CreateRuleCommand(CreateRuleData::new(text: 'Use tabs')));

        $this->assertContains(DialogReferenceData::to(CommentForm::class)->key, $this->groupKeysOf("rule:{$rule->id}"));
    }

    public function test_the_comment_form_of_a_record_comments_on_it_when_sent(): void
    {
        $this->actor();

        $document = $this->document();
        $subject = "document:{$document->id}";
        $request = new MenuRequest(RecordMenu::KEY, $subject, $this->actor());
        $menu = $this->app->make(ContextMenuRegistry::class)->open($request)->get();

        $form = array_find(
            $menu->forms,
            static fn ($found): bool => $found->dialog->key === DialogReferenceData::to(CommentForm::class)->key,
        );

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

        $comment = $this->dispatch(
            new CreateCommentCommand(CreateCommentData::new(text: 'Looks good', record: "document:{$document->id}")),
        );

        $needle = DialogReferenceData::to(CommentForm::class)->key;
        $haystack = $this->groupKeysOf("comment:{$comment->id}");

        $this->assertNotContains(
            $needle,
            $haystack,
        );
    }

    public function test_a_memory_offers_no_comment(): void
    {
        $this->actor();

        $memory = $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new(text: 'Use tabs', weight: 5)));
        $needle = DialogReferenceData::to(CommentForm::class)->key;
        $haystack = $this->groupKeysOf("memory:{$memory->id}");

        $this->assertNotContains(
            $needle,
            $haystack,
        );
    }

    public function test_with_comments_switched_off_no_menu_offers_comment(): void
    {
        $this->actor();

        $document = $this->document();

        config(['journal.domains' => array_values(array_diff(config('journal.domains'), [CommentsDomain::class]))]);

        $this->app->forgetInstance(DomainRegistry::class);

        $needle = DialogReferenceData::to(CommentForm::class)->key;
        $haystack = $this->groupKeysOf("document:{$document->id}");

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
        $request = new MenuRequest(RecordMenu::KEY, $subject, $this->actor());

        return $this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray()['groups'];
    }

    /**
     * A document to open the menu of.
     */
    private function document(): object
    {
        return $this->dispatch(
            new CreateDocumentCommand(
                CreateDocumentData::new(title: 'Plan', abstract: 'What we do next.', body: '# Plan'),
            ),
        );
    }
}
