<?php

declare(strict_types=1);

namespace Tests\Unit\Ui;

use App\Connections\Layout\LayoutBodyData;
use App\Http\Pages\Terminals\Partials\AgentTerminalPart;
use App\Terminals\Data\TerminalWindowData;
use App\Http\Components\Layout\LayoutPartData;
use App\Http\Components\Publication\PublicationPage;
use App\Http\Components\Publication\PublicationTab;
use App\Terminals\Enums\LayoutTag;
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
        $this->assertSame(LayoutTag::Tabs, $tabs->tag);
        $this->assertSame([false, true], array_map(fn ($tab) => $tab->isChosen, $tabs->tabs));
        $this->assertSame('references', $tabs->children[0]->key);
    }

    public function test_a_choice_the_page_does_not_have_shows_its_first_tab(): void
    {
        $tabs = $this->page()->layout('nothing-like-it')->root->children[1];

        $this->assertSame(['text' => 1, 'references' => 0], $this->reads);
        $this->assertTrue($tabs->tabs[0]->isChosen);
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
        $this->assertSame(LayoutTag::Body, $body->tag);
        $this->assertInstanceOf(LayoutBodyData::class, $body->body);
        $this->assertStringContainsString('<strong>bold</strong>', $body->body->html);
        $this->assertStringNotContainsString('<script>', $body->body->html);
    }

    public function test_a_native_part_carries_its_component_and_typed_props(): void
    {
        $part = LayoutPartData::build()
            ->asNative()
            ->key('terminal-mount')
            ->native(
                AgentTerminalPart::from([
                    'key' => 'terminal',
                    'props' => ['agentId' => 'terminal-agent'],
                ]),
            )
            ->finish();

        $this->assertSame(2, $part->assertWithinCatalogue());
        $this->assertInstanceOf(AgentTerminalPart::class, $part->native);
        $this->assertSame('web:web/pages/web/AgentTerminalPart', $part->native->renderer);
        $this->assertInstanceOf(TerminalWindowData::class, $part->native->props);
        $this->assertSame('terminal-agent', $part->native->props->agentId);
    }

    private function page(): PublicationPage
    {
        return PublicationPage::build()
            ->title('Entry 7')
            ->metadata(
                [LayoutPartData::build()
                    ->asText()
                    ->key('edition')
                    ->value('Second edition')
                    ->style('muted')
                    ->finish()],
            )
            ->summary('Its summary')
            ->body($this->body(...))
            ->tabs(
                [
                    PublicationTab::deferred('text', 'Text', fn () => LayoutPartData::build()
                        ->asBody()
                        ->key('text')
                        ->body($this->body())
                        ->finish()),
                    PublicationTab::deferred('references', 'References', function (): LayoutPartData {
                        $this->reads['references']++;

                        return LayoutPartData::build()
                            ->asNotice()
                            ->key('references')
                            ->style('empty')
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
