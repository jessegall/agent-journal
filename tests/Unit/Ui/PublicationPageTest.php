<?php

declare(strict_types=1);

namespace Tests\Unit\Ui;

use App\Connections\Layout\LayoutBodyData;
use App\Http\Components\Body\LayoutBody;
use App\Http\Components\Component\Component;
use App\Http\Components\Component\ComponentTree;
use App\Http\Components\Notice\Enums\NoticeStyle;
use App\Http\Components\Notice\LayoutNotice;
use App\Http\Components\Publication\PublicationPage;
use App\Http\Components\Publication\PublicationTab;
use App\Http\Components\Tabs\Tabs;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Http\Pages\Terminals\Partials\AgentTerminalPart;
use App\Terminals\Data\TerminalWindowData;
use Tests\TestCase;

/**
 * The shared publication recipe reads only the tab a window chose, and the body once when there are no tabs.
 */
final class PublicationPageTest extends TestCase
{
    /**
     * @var array<string, int>
     */
    private array $reads = ['text' => 0, 'references' => 0];

    public function test_a_page_opened_on_references_reads_no_text(): void
    {
        $root = $this->page()->layout('references')->root;
        $tabs = $root->children[1];

        $this->assertSame(['text' => 0, 'references' => 1], $this->reads);
        $this->assertInstanceOf(Tabs::class, $tabs);
        $this->assertSame([false, true], array_map(fn ($tab) => $tab->isChosen, $tabs->choices));
        $this->assertSame('references', $tabs->shown->key);
    }

    public function test_a_choice_the_page_does_not_have_shows_its_first_tab(): void
    {
        $tabs = $this->page()->layout('nothing-like-it')->root->children[1];

        $this->assertSame(['text' => 1, 'references' => 0], $this->reads);
        $this->assertTrue($tabs->choices[0]->isChosen);
    }

    public function test_a_page_with_no_tabs_shows_its_trusted_body_once(): void
    {
        $page = PublicationPage::build()
            ->title('Entry 7')
            ->metadata([])
            ->summary('Its summary')
            ->body($this->body(...))
            ->tabs([])
            ->finish();

        $body = $page->layout('')->root->children[1];

        $this->assertSame(1, $this->reads['text']);
        $this->assertInstanceOf(LayoutBody::class, $body);
        $this->assertInstanceOf(LayoutBodyData::class, $body->body);
        $this->assertStringContainsString('<strong>bold</strong>', $body->body->html);
        $this->assertStringNotContainsString('<script>', $body->body->html);
    }

    public function test_a_native_part_carries_its_component_and_typed_props(): void
    {
        $part = AgentTerminalPart::from([
            'key' => 'terminal-mount',
            'props' => ['agentId' => 'terminal-agent'],
        ]);

        $this->assertSame(1, new ComponentTree()->total($part, 'root'));
        $this->assertSame('web:web/pages/web/AgentTerminalPart', $part->renderer);
        $this->assertInstanceOf(TerminalWindowData::class, $part->props);
        $this->assertSame('terminal-agent', $part->props->agentId);
    }

    private function page(): PublicationPage
    {
        return PublicationPage::build()
            ->title('Entry 7')
            ->metadata(
                [LayoutText::build()
                    ->key('edition')
                    ->text('Second edition')
                    ->style(TextStyle::Muted)
                    ->finish()],
            )
            ->summary('Its summary')
            ->body($this->body(...))
            ->tabs(
                [
                    PublicationTab::deferred(
                        'text',
                        'Text',
                        fn () => LayoutBody::from(['key' => 'text', 'body' => $this->body()]),
                    ),
                    PublicationTab::deferred('references', 'References', function (): Component {
                        $this->reads['references']++;

                        return LayoutNotice::build()
                            ->key('references')
                            ->style(NoticeStyle::Empty)
                            ->title('No references.')
                            ->finish();
                    }),
                ],
            )
            ->finish();
    }

    private function body(): LayoutBodyData
    {
        $this->reads['text']++;

        return LayoutBodyData::fromMarkdown("Some **bold** text.\n\n<script>alert(1)</script>");
    }
}
