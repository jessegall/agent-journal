<?php

declare(strict_types=1);

namespace Tests\Unit\Ui;

use App\Declarations\Page;
use App\Exceptions\LayoutRefused;
use App\Http\Components\Action\Enums\ActionStyle;
use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Collection\Enums\CollectionStyle;
use App\Http\Components\Collection\LayoutCollection;
use App\Http\Components\Collection\LayoutFactValueData;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Component\ComponentTree;
use App\Http\Components\Dialog\LayoutDialog;
use App\Http\Components\Dialog\LayoutDialogData;
use App\Http\Components\Field\Enums\FieldStyle;
use App\Http\Components\Field\LayoutField;
use App\Http\Components\Field\LayoutFieldData;
use App\Http\Components\Form\Enums\FormStyle;
use App\Http\Components\Form\LayoutForm;
use App\Http\Components\Form\LayoutFormData;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Notice\Enums\NoticeStyle;
use App\Http\Components\Notice\LayoutNotice;
use App\Http\Components\Progress\Enums\ProgressStyle;
use App\Http\Components\Progress\LayoutProgress;
use App\Http\Components\Progress\LayoutProgressData;
use App\Http\Components\Text\Enums\BadgeTone;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Navigation\Declarations\DomainClient;
use App\Navigation\Enums\Icon;
use App\Profiles\Enums\SlotContextType;
use App\Settings\Enums\ActionMethod;
use App\Text\Declarations\Section;
use App\Text\Exceptions\InvalidSectionDeclaration;
use App\Web\Creation\Exceptions\MissingFields;
use App\Web\Creation\SurfaceContexts;
use App\Web\Exceptions\InvalidPageDeclaration;
use Illuminate\Http\Request;
use Spatie\LaravelData\Optional;
use Tests\Fixtures\ClientDeclarations\Desk\NotesResolver;
use Tests\Fixtures\ClientDeclarations\Library\BooksPaneData;
use Tests\Fixtures\ClientDeclarations\RecentNotesPage;
use Tests\Fixtures\ClientDeclarations\RecentNotesPageBuilder;
use Tests\Fixtures\ClientDeclarations\Shelf\Http\Pages\ShelfLayoutPageBuilder;
use Tests\Fixtures\ClientDeclarations\Shelf\Http\Pages\ShelfLayoutPageData;
use Tests\Fixtures\ClientDeclarations\ShelfSectionLayoutResolver;
use Tests\TestCase;

/**
 * A page a domain declares as a layout: its reader must return a layout, and a layout that breaks the catalogue of
 * box, text, collection and notice is refused whole, naming the part.
 */
final class DeclaredLayoutTest extends TestCase
{
    private const string OWNER_ONLY_REASON = 'Only the owner approves';

    public function test_a_part_requires_a_key_before_it_finishes(): void
    {
        $this->expectExceptionObject(MissingFields::forType(LayoutText::class, 'key'));

        LayoutText::build()->text('Title')->finish();
    }

    public function test_nullable_part_fields_preserve_explicit_null_and_the_shape_defaults(): void
    {
        $notice = LayoutNotice::build()->key('empty')->style(NoticeStyle::Neutral)->title('Empty')->detail(null)->finish();

        $this->assertNull($notice->detail);
        $this->assertSame([], $notice->children);
        $this->assertInstanceOf(Optional::class, $notice->placeholders);
    }

    public function test_a_layout_page_is_drawn_by_the_shared_renderer_from_its_readers_layout(): void
    {
        $page = Page::build()
            ->key('shelf')
            ->title('Shelf')
            ->icon(Icon::Docs)
            ->pageType(ShelfLayoutPageData::class)
            ->pageBuilder(ShelfLayoutPageBuilder::class)
            ->declaredLayout()
            ->finish()->at('shelf');

        $this->assertSame(ShelfLayoutPageData::class, $page->surface->type);
        $this->assertSame(DomainClient::DECLARED_LAYOUT, $page->surface->component);
        $this->assertSame('shelf', $page->path);

        $layout = new ShelfLayoutPageBuilder()->build($this->app->make(SurfaceContexts::class)->forVisit(Request::create('/shelf')));

        $this->assertSame(
            ['title', 'books', 'none-lent'],
            array_map(fn (Component $part) => $part->key, $layout->root->children),
        );
    }

    public function test_a_layout_page_whose_reader_returns_other_data_is_refused(): void
    {
        $this->expectException(InvalidPageDeclaration::class);

        $this->expectExceptionMessage(
            InvalidPageDeclaration::typePresentsNoLayout('notes', BooksPaneData::class)->getMessage(),
        );

        Page::build()
            ->key('notes')
            ->title('Notes')
            ->icon(Icon::Docs)
            ->pageType(BooksPaneData::class)
            ->pageBuilder(RecentNotesPageBuilder::class)
            ->declaredLayout()
            ->finish();
    }

    public function test_a_page_that_declares_no_layout_is_refused(): void
    {
        $this->expectExceptionObject(MissingFields::forType(Page::class, 'component'));

        Page::build()
            ->key('notes')
            ->title('Notes')
            ->icon(Icon::Docs)
            ->pageType(RecentNotesPage::class)
            ->pageBuilder(RecentNotesPageBuilder::class)
            ->finish();
    }

    public function test_a_layout_section_is_drawn_by_the_shared_renderer_and_refuses_other_data(): void
    {
        $section = Section::layout('lent', 'Lent', 'library.inspector', SlotContextType::Nothing, ShelfSectionLayoutResolver::class);

        $this->assertTrue($section->isDeclared);
        $this->assertSame(DomainClient::DECLARED_LAYOUT, $section->component);

        $this->expectException(InvalidSectionDeclaration::class);

        Section::layout('notes', 'Notes', 'library.inspector', SlotContextType::Nothing, NotesResolver::class);
    }

    public function test_two_children_with_one_key_are_refused_by_their_path(): void
    {
        $this->expectException(LayoutRefused::class);
        $this->expectExceptionMessage(LayoutRefused::siblingKeyRepeated('root.list', 'same')->getMessage());

        LayoutTree::build()
            ->root(
                LayoutBox::build()
                    ->key('root')
                    ->style(BoxStyle::Stack)
                    ->children(
                        LayoutBox::build()
                            ->key('list')
                            ->style(BoxStyle::Stack)
                            ->children(
                                LayoutText::build()->key('same')->text('a')->finish(),
                                LayoutText::build()->key('same')->text('b')->finish(),
                            )
                            ->finish(),
                    )
                    ->finish(),
            )
            ->finish();
    }

    public function test_a_status_line_a_retry_notice_and_a_zoned_time_are_declared_parts(): void
    {
        $layout = LayoutTree::build()
            ->root(
                LayoutBox::build()
                    ->key('root')
                    ->style(BoxStyle::Stack)
                    ->children(
                        LayoutNotice::build()->key('status')->style(NoticeStyle::Status)->title('')->finish(),
                        LayoutNotice::build()->key('retry')->style(NoticeStyle::Retry)->title('Not read')->finish(),
                        LayoutText::build()->key('ended')->text('Ended')->style(TextStyle::ZonedTime)->finish(),
                        LayoutBox::build()->key('body')->style(BoxStyle::PageBody)->finish(),
                        LayoutBox::build()->key('home')->style(BoxStyle::Full)->finish(),
                    )
                    ->finish(),
            )
            ->finish();

        $this->assertSame(
            ['status', 'retry', 'zoned-time', 'page-body', 'full'],
            array_map(fn (Component $part) => $part->style->value, $layout->root->children),
        );
    }

    public function test_actions_fields_and_badges_carry_their_own_bindings(): void
    {
        $layout = LayoutTree::build()
            ->root(
                LayoutBox::build()
                    ->key('root')
                    ->style(BoxStyle::Stack)
                    ->children(
                        LayoutAction::build()
                            ->key('open')
                            ->label('Open')
                            ->action(LayoutActionData::build()->href('/plans/1')->finish())
                            ->finish(),
                        LayoutAction::build()
                            ->key('next')
                            ->label('Next page')
                            ->action(LayoutActionData::build()->query(['cursor' => 'abc'])->finish())
                            ->finish(),
                        LayoutAction::build()
                            ->key('approve')
                            ->label('Approve')
                            ->action(LayoutActionData::build()->reason(self::OWNER_ONLY_REASON)->finish())
                            ->style(ActionStyle::Primary)
                            ->finish(),
                        LayoutField::build()
                            ->key('filter')
                            ->label('Filter')
                            ->field(LayoutFieldData::build()->name('q')->value('oak')->finish())
                            ->finish(),
                        LayoutText::build()->asBadge()->key('state')->text('Open')->tone(BadgeTone::Good)->finish(),
                    )
                    ->finish(),
            )
            ->finish();

        [$open, $next, $approve, $filter, $state] = $layout->root->children;
        $this->assertInstanceOf(LayoutActionData::class, $open->action);
        $this->assertInstanceOf(LayoutActionData::class, $next->action);
        $this->assertInstanceOf(LayoutActionData::class, $approve->action);
        $this->assertInstanceOf(LayoutFieldData::class, $filter->field);
        $this->assertSame('/plans/1', $open->action->href);
        $this->assertSame(['cursor' => 'abc'], $next->action->query);
        $this->assertSame(self::OWNER_ONLY_REASON, $approve->action->reason);
        $this->assertSame(['q', 'oak'], [$filter->field->name, $filter->field->value]);
        $this->assertSame('good', $state->tone->value);
    }

    public function test_a_submitting_action_outside_a_form_is_refused(): void
    {
        $this->expectException(LayoutRefused::class);
        $this->expectExceptionMessage(LayoutRefused::submitOutsideForm('root.save')->getMessage());

        LayoutTree::build()
            ->root(
                LayoutBox::build()
                    ->key('root')
                    ->style(BoxStyle::Stack)
                    ->children(
                        LayoutAction::build()
                            ->key('save')
                            ->label('Save')
                            ->action(LayoutActionData::build()->submits(true)->finish())
                            ->finish(),
                    )
                    ->finish(),
            )
            ->finish();
    }

    public function test_a_form_holds_its_fields_and_its_submitting_action(): void
    {
        $layout = LayoutTree::build()
            ->root(
                LayoutForm::build()
                    ->key('settle')
                    ->form(
                        LayoutFormData::build()
                            ->method(ActionMethod::Post)
                            ->href('/documents/reports/42/settle')
                            ->fixed(['revision' => 1])
                            ->finish(),
                    )
                    ->style(FormStyle::Inline)
                    ->children(
                        LayoutField::build()
                            ->key('reason')
                            ->label('Reason')
                            ->field(LayoutFieldData::build()->name('reason')->value('')->finish())
                            ->style(FieldStyle::Text)
                            ->finish(),
                        LayoutAction::build()
                            ->key('save')
                            ->label('Settle')
                            ->action(LayoutActionData::build()->submits(true)->finish())
                            ->style(ActionStyle::Primary)
                            ->finish(),
                    )
                    ->finish(),
            )
            ->finish();

        $this->assertInstanceOf(LayoutFormData::class, $layout->root->form);
        $this->assertSame(['revision' => 1], $layout->root->form->fixed);
        $this->assertSame(['reason', 'save'], array_map(fn (Component $part) => $part->key, $layout->root->children));
    }

    public function test_a_tone_on_text_that_is_no_badge_is_refused(): void
    {
        $this->expectException(LayoutRefused::class);
        $this->expectExceptionMessage(LayoutRefused::toneNotAllowed('root')->getMessage());

        LayoutTree::build()
            ->root(LayoutText::build()->key('state')->text('Open')->tone(BadgeTone::Good)->finish())
            ->finish();
    }

    public function test_a_divider_holding_children_is_refused(): void
    {
        $this->expectException(LayoutRefused::class);
        $this->expectExceptionMessage(LayoutRefused::childrenNotAllowed('root', LayoutBox::class)->getMessage());

        LayoutTree::build()
            ->root(
                LayoutBox::build()
                    ->key('root')
                    ->style(BoxStyle::Divider)
                    ->children(LayoutText::build()->key('title')->text('Hi')->finish())
                    ->finish(),
            )
            ->finish();
    }

    public function test_a_layout_deeper_than_the_limit_is_refused(): void
    {
        $part = LayoutText::build()->key('leaf')->text('deep')->finish();

        foreach (range(0, ComponentTree::DEPTH_LIMIT) as $level) {
            $part = LayoutBox::build()
                ->key("level-{$level}")
                ->style(BoxStyle::Stack)
                ->children($part)
                ->finish();
        }

        $levels = array_map(fn (int $level) => "level-{$level}", range(ComponentTree::DEPTH_LIMIT - 1, 0));

        $this->expectException(LayoutRefused::class);

        $this->expectExceptionMessage(
            LayoutRefused::tooDeep('root.'.implode('.', $levels).'.leaf', ComponentTree::DEPTH_LIMIT)->getMessage(),
        );

        LayoutTree::build()->root($part)->finish();
    }

    public function test_a_collection_past_its_row_limit_is_refused(): void
    {
        $rows = array_map(
            fn (int $row) => LayoutRowData::build()->key("row-{$row}")->label("Row {$row}")->value('')->finish(),
            range(0, LayoutCollection::ROW_LIMIT),
        );

        $this->expectException(LayoutRefused::class);

        $this->expectExceptionMessage(
            LayoutRefused::tooManyRows('root', count($rows), LayoutCollection::ROW_LIMIT)->getMessage(),
        );

        LayoutTree::build()
            ->root(LayoutCollection::build()->key('rows')->style(CollectionStyle::List)->rows($rows)->finish())
            ->finish();
    }

    public function test_a_skeleton_carries_its_placeholder_rows_and_a_plain_notice_can_not_claim_that_style(): void
    {
        $skeleton = LayoutNotice::build()
            ->asSkeleton()
            ->key('loading')
            ->placeholders(3)
            ->title('Loading tasks')
            ->finish();

        $this->assertSame(1, new ComponentTree()->total($skeleton, 'root'));
        $this->assertSame(3, $skeleton->placeholders);
        $this->assertSame('skeleton', $skeleton->style->value);

        $this->expectException(LayoutRefused::class);

        LayoutTree::build()
            ->root(
                LayoutNotice::build()
                    ->key('loading')
                    ->style(NoticeStyle::Skeleton)
                    ->title('Loading tasks')
                    ->finish(),
            )
            ->finish();
    }

    public function test_a_stale_notice_holds_its_reason_in_the_notice_style_of_that_name(): void
    {
        $stale = LayoutNotice::build()->asStale()->key('stale')->title('Offline')->finish();

        $this->assertSame(1, new ComponentTree()->total($stale, 'root'));
        $this->assertSame('stale', $stale->style->value);
        $this->assertSame('Offline', $stale->text);
    }

    public function test_the_parts_that_lead_and_trail_a_row_count_and_are_checked_with_the_layout(): void
    {
        $row = LayoutRowData::build()
            ->key('run-1')
            ->label('Run 1')
            ->leading(
                [LayoutText::build()
                    ->key('driver')
                    ->text('Claude')
                    ->style(TextStyle::Driver)
                    ->finish()],
            )
            ->trailing(
                [LayoutText::build()->asBadge()->key('state')->text('Running')->tone(BadgeTone::Busy)->finish()],
            )
            ->finish();

        $collection = LayoutCollection::build()->key('rows')->style(CollectionStyle::List)->rows([$row])->finish();

        $this->assertSame(3, new ComponentTree()->total($collection, 'root'));

        $this->expectException(LayoutRefused::class);

        $toned = LayoutRowData::build()
            ->key('run-2')
            ->label('Run 2')
            ->trailing(
                [LayoutText::build()
                    ->key('state')
                    ->text('Running')
                    ->tone(BadgeTone::Busy)
                    ->finish()],
            )
            ->finish();

        $refused = LayoutCollection::build()
            ->key('rows')
            ->style(CollectionStyle::List)
            ->rows([$toned])
            ->finish();

        new ComponentTree()->total($refused, 'root');
    }

    public function test_a_fact_value_holds_pieces_that_link_only_when_they_have_an_address(): void
    {
        $value = LayoutFactValueData::build()->linkedPieces([['Task 3', '/tasks/3'], ['Task 4', null]])->finish();

        $this->assertSame('/tasks/3', $value->pieces[0]->href);
        $this->assertInstanceOf(Optional::class, $value->pieces[1]->href);
    }

    public function test_a_dialog_holds_its_opener_then_its_form_with_the_footer_that_sends_it(): void
    {
        $dialog = LayoutDialog::build()
            ->key('create')
            ->dialog(LayoutDialogData::build()->title('Create task')->confirmation('Task created')->finish())
            ->opener(
                LayoutAction::build()
                    ->key('open')
                    ->label('Create task')
                    ->action(LayoutActionData::build()->query([])->finish())
                    ->finish(),
            )
            ->sheet(
                LayoutFormData::build()->method(ActionMethod::Post)->href('/tasks')->isKeyed(true)->finish(),
                [LayoutField::build()
                    ->key('title')
                    ->label('Title')
                    ->field(LayoutFieldData::build()->name('title')->finish())
                    ->style(FieldStyle::Text)
                    ->finish()],
                [LayoutAction::build()
                    ->key('send')
                    ->label('Create')
                    ->action(LayoutActionData::build()->submits(true)->finish())
                    ->style(ActionStyle::Primary)
                    ->finish()],
            )
            ->finish();

        $this->assertSame(['open', 'form'], [$dialog->opener->key, $dialog->form->key]);

        $this->assertSame(['title', 'footer'], array_map(
            fn (Component $part) => $part->key,
            $dialog->form->children,
        ));

        $this->assertGreaterThan(1, new ComponentTree()->total($dialog, 'root'));
        $this->assertInstanceOf(Optional::class, $dialog->dialog->undo);
    }

    public function test_a_progress_part_carries_its_reading_and_picks_its_style_by_whether_it_counts(): void
    {
        $meter = LayoutProgress::build()
            ->key('week')
            ->progress(
                LayoutProgressData::build()
                    ->value(72)
                    ->max(100)
                    ->label('Weekly allowance')
                    ->unit('percent')
                    ->finish(),
            )
            ->finish();
        $counted = LayoutProgress::build()
            ->key('tasks')
            ->progress(LayoutProgressData::build()->value(3)->max(8)->label('Plan 4')->unit('tasks')->finish())
            ->style(ProgressStyle::Counted)
            ->finish();

        $this->assertSame(1, new ComponentTree()->total($meter, 'root'));
        $this->assertSame('meter', $meter->style->value);
        $this->assertSame('counted', $counted->style->value);
        $this->assertSame(72.0, $meter->progress->value);
        $this->assertSame(8.0, $counted->progress->max);
    }

    public function test_a_usage_part_is_a_meter_with_its_percent_and_in_a_row_carries_its_tip(): void
    {
        $reader = LayoutProgress::build()
            ->asUsage()
            ->key('week')
            ->progress(
                LayoutProgressData::build()
                    ->value(72)
                    ->max(100)
                    ->label('This week used')
                    ->unit('percent')
                    ->finish(),
            )
            ->finish();
        $row = LayoutProgress::build()
            ->asUsage()
            ->key('usage')
            ->progress(
                LayoutProgressData::build()
                    ->value(72)
                    ->max(100)
                    ->label('Usage')
                    ->unit('percent')
                    ->finish(),
            )
            ->tip('This week 72% used')
            ->finish();

        $this->assertSame(1, new ComponentTree()->total($reader, 'root'));
        $this->assertSame(['usage', null], [$reader->style->value, $reader->detail]);
        $this->assertSame(['usage-row', 'This week 72% used'], [$row->style->value, $row->detail]);
        $this->assertSame(100.0, $row->progress->max);
    }

    public function test_a_share_part_is_a_short_meter_of_the_pieces_finished(): void
    {
        $share = LayoutProgress::build()
            ->asShare()
            ->key('progress')
            ->progress(LayoutProgressData::build()->value(3)->max(8)->label('Plan 4')->unit('tasks')->finish())
            ->finish();

        $this->assertSame(1, new ComponentTree()->total($share, 'root'));
        $this->assertSame('share', $share->style->value);
        $this->assertSame([3.0, 8.0], [$share->progress->value, $share->progress->max]);
    }
}
