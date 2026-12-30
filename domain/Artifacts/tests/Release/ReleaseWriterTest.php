<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Release;

use Domain\Artifacts\Release\ReleaseFile;
use Domain\Artifacts\Release\ReleaseNames;
use Domain\Artifacts\Release\ReleaseWord;
use Domain\Artifacts\Release\ReleaseWriter;
use Domain\Artifacts\Still\ScreenNotShown;
use Domain\Artifacts\Tests\Still\WritesScreens;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReleaseWriter::class)]
final class ReleaseWriterTest extends EngineTestCase
{
    use WritesScreens;

    #[TestWith(['.a:hover::after{content:"touched"}'])]
    #[TestWith(['.a:focus-within{color:red}'])]
    #[TestWith(['.a:not(:active){display:none}'])]
    #[TestWith(['@media (prefers-color-scheme: dark){.a::after{content:"dark"}}'])]
    #[TestWith(['@media (hover: hover){.a{display:none}}'])]
    #[TestWith(['@supports (display:grid){.a::after{content:"supported"}}'])]
    #[TestWith(['@keyframes late{to{opacity:1}}'])]
    #[TestWith(['@starting-style{.a{opacity:0}}'])]
    public function test_a_rule_that_waits_for_a_device_time_or_touch_goes(string $css): void
    {
        $file = $this->public('<p class="a">Orders</p>', ".a{margin:0}{$css}");

        $this->assertStringContainsString('<style>.a{margin:0}</style>', $file->html);
    }

    public function test_motion_and_values_of_the_device_go_also_inside_nested_rules_and_inline(): void
    {
        $file = $this->public(
            '<p class="a" style="transition:opacity 9s;color:red">Orders</p>',
            '.a{animation:late 9s 60s;margin:0;& b{-webkit-transition:none;top:env(safe-area-inset-top);left:0}'
            .'color:light-dark(white,black)}',
        );

        $this->assertStringContainsString('<style>.a{margin:0;& b{left:0}}</style>', $file->html);
        $this->assertStringContainsString('<p class="a" style="color:red">Orders</p>', $file->html);
    }

    public function test_conditions_of_width_and_height_stay(): void
    {
        $file = $this->public(
            '<p class="a">Orders</p>',
            '@media screen and (min-width: 700px) and (max-height:50em){.a{margin:0}}',
        );

        $this->assertStringContainsString('@media screen and (min-width: 700px) and (max-height:50em){.a{margin:0}}', $file->html);
    }

    public function test_a_block_that_could_close_is_written_open_as_a_plain_one(): void
    {
        $file = $this->public(
            '<details><summary>More</summary>Secret words</details>',
            'details[open]>summary{margin:0}details:not([open]){display:none}',
        );

        $this->assertStringContainsString(
            '<div class="journal-details"><div class="journal-summary">More</div>Secret words</div>',
            $file->html,
        );
        $this->assertStringContainsString('.journal-details>.journal-summary{margin:0}', $file->html);
        $this->assertStringContainsString('.journal-details:not(*){display:none}', $file->html);
    }

    public function test_what_is_hidden_and_what_only_its_maker_reads_does_not_leave(): void
    {
        $file = $this->public(
            '<p hidden>one</p><p style="display: none">two</p><p data-source-key="src/three.ts">shown</p>'
            .'<p style="display:none !important;display:block">four</p><p id="spare" class="spare used">five</p>'
            .'<svg><symbol id="icon"><path d="M0 0"></path></symbol><use href="#icon"></use></svg>',
            '.used{margin:0}',
        );

        $this->assertStringContainsString('<p>shown</p><p class="used">five</p>', $file->html);
        $this->assertStringContainsString('<symbol id="icon">', $file->html);
        $this->assertDoesNotMatchRegularExpression('/>one|>two|three|>four|spare|data-/', $file->html);
    }

    public function test_every_word_that_leaves_is_listed(): void
    {
        $file = $this->public(
            '<p style="position:absolute;left:-999px" title="Hint">Off screen</p><p style="color:white">White</p>',
            'p::after{content:"Made by \\41 da"}',
        );

        $words = array_column($file->words, 'words');

        foreach (['Off screen', 'White', 'Hint', 'Made by Ada'] as $expected) {
            $this->assertContains($expected, $words);
        }
    }

    public function test_the_names_the_styles_give_are_listed(): void
    {
        $file = $this->public(
            '<p class="used" style="--note-inline:1;font-family:Inline Face">a</p>',
            ':root{--acme-discount:10%}@layer acme.pricing{.used{margin:var(--acme-gap)}}.acme-only{margin:0}'
            .'#acme-mark{margin:0}[title=acme-title]{margin:0}@font-face{font-family:AcmeFace}'
            .'.used{font:bold 12px Acme Grotesk,serif;grid-area:acme-area;counter-reset:acme-count}',
        );

        $listed = array_column(
            array_filter($file->words, static fn (ReleaseWord $word): bool => $word->where === 'style'),
            'words',
        );

        foreach ([
            '--acme-discount',
            '--acme-gap',
            'acme.pricing',
            'acme-only',
            'acme-mark',
            'acme-title',
            'AcmeFace',
            'Acme Grotesk',
            'acme-area',
            'acme-count',
            '--note-inline',
            'Inline Face',
        ] as $name) {
            $this->assertContains($name, $listed);
        }
    }

    public function test_every_name_that_is_no_known_word_of_css_is_listed(): void
    {
        $css = '.a{acme-property:acme-value;margin:5acmeunit;mask:url(#acme-shape)}'
            .'acme-element{color:red}p:lang(acme-lang){display:block}';

        $file = $this->writer()->write($this->shell()->around('<p class="a">Orders</p>', '1280', $css), 1280);

        $listed = array_column(
            array_filter($file->words, static fn (ReleaseWord $word): bool => $word->where === 'style'),
            'words',
        );

        foreach ([
            'acme-property',
            'acme-value',
            'acmeunit',
            'acme-shape',
            'acme-element',
            'acme-lang',
        ] as $name) {
            $this->assertContains($name, $listed, $file->html);
        }

        foreach (['margin', 'mask', 'color', 'red', 'p', 'display', 'block', 'px', '1px'] as $word) {
            $this->assertNotContains($word, $listed);
        }

        $this->assertContains('acmecall', new ReleaseNames()->of('.a{width:acmecall(1px)}'));
    }

    public function test_the_same_screen_gives_the_same_bytes_and_its_own_file_reads_back_as_itself(): void
    {
        $first = $this->public('<h1 class="t">Orders</h1>', '.t{margin:0}', 390);
        $again = $this->writer()->write($first->html, 390);

        $this->assertSame($first->html, $again->html);
        $this->assertStringContainsString('content="width=390"', $first->html);
    }

    public function test_a_font_that_is_no_woff2_goes_and_a_checked_one_stays(): void
    {
        $good = 'data:font/woff2;base64,'.base64_encode('wOF2font');
        $bad = 'data:font/woff2;base64,'.base64_encode('<svg>');

        $file = $this->writer()->write(
            $this->shell()->around('<p>a</p>', '1280', "@font-face{font-family:a;src:url({$good})}@font-face{src:url({$bad})}"),
            1280,
        );

        $this->assertStringContainsString($good, $file->html);
        $this->assertStringNotContainsString($bad, $file->html);
    }

    public function test_a_finished_file_that_is_no_text_is_refused(): void
    {
        $this->expectException(ScreenNotShown::class);

        $this->writer()->write("\xC3\x28", 1280);
    }

    /**
     * The public file of a screen as the private writer finishes it.
     */
    private function public(string $html, string $css = '', int $width = 1280): ReleaseFile
    {
        return $this->writer()->write($this->written($html, [$css])->html, $width);
    }

    private function writer(): ReleaseWriter
    {
        return new ReleaseWriter($this->shell());
    }
}
