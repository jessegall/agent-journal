<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Still;

use Domain\Artifacts\Still\FinishedScreen;
use Domain\Artifacts\Still\NotShownReason;
use Domain\Artifacts\Still\ScreenList;
use Domain\Artifacts\Still\ScreenNotShown;
use Domain\Artifacts\Still\ScreenSource;
use Domain\Artifacts\Still\ScreenWriter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ScreenWriter::class)]
final class ScreenWriterTest extends EngineTestCase
{
    use WritesScreens;

    private const string LINK = '<link rel=prerender href=//x>';

    public function test_what_a_stylesheet_of_a_design_system_loses_is_not_noted(): void
    {
        $source = new ScreenSource(
            '<p>a</p>',
            1280,
            800,
            ['p{width:madeup(1px)}', 'p{width:other(1px)}'],
            quietStyles: 1,
        );

        $screen = new ScreenWriter($this->shell())->write($source);

        $this->assertSame([['style_function', 'other']], $this->leftOut($screen));
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function attacks(): array
    {
        $link = self::LINK;

        return [
            'a link in a data attribute' => [
                '<p data-x="'.$link.'">a</p>',
                '<p data-x="&lt;link rel=prerender href=//x&gt;">a</p>',
                '',
            ],
            'a link written as words in a textarea' => [
                '<textarea>&lt;/textarea&gt;&lt;link rel=prerender href=//x&gt;</textarea>',
                '<textarea readonly="readonly">&lt;/textarea&gt;&lt;link rel=prerender href=//x&gt;</textarea>',
                '',
            ],
            'inside an svg title' => ['<svg><title>'.$link.'</title></svg>', '<svg><title></title></svg>', 'link'],
            'inside svg desc' => ['<svg><desc><iframe src=//x></iframe></desc></svg>', '<svg><desc></desc></svg>', ''],
            'inside foreignObject' => ['<svg><foreignObject>'.$link.'</foreignObject></svg>', '<svg></svg>', ''],
            'inside mathml' => [
                '<math><mi>'.$link.'</mi><annotation-xml>'.$link.'</annotation-xml></math>',
                '',
                'math',
            ],
            'inside a select' => ['<select>'.$link.'</select>', '<select disabled="disabled"></select>', ''],
            'inside a table' => ['<table>'.$link.'</table>', '<table></table>', 'link'],
            'inside a template' => ['<template>'.$link.'</template>', '', 'template'],
            'inside a shadow root' => [
                '<div><template shadowrootmode=open>'.$link.'</template></div>',
                '<div></div>',
                '',
            ],
            'inside noscript' => ['<noscript>'.$link.'</noscript>', '', 'noscript'],
            'inside noembed' => ['<noembed>'.$link.'</noembed>', '', 'noembed'],
            'inside noframes' => ['<noframes>'.$link.'</noframes>', '', 'noframes'],
            'inside xmp' => ['<xmp>'.$link.'</xmp>', '', 'xmp'],
            'after plaintext' => ['<plaintext>'.$link, '', 'plaintext'],
            'every rel' => [
                '<link rel=prefetch href=//x><link rel=preload href=//x><link rel=modulepreload href=//x>'.self::LINK
                .'<link rel=dns-prefetch href=//x><link rel=preconnect href=//x><link rel=stylesheet href=//x>'
                .'<link rel=icon href=//x><link rel=manifest href=//x>',
                '',
                'link',
            ],
            'a refresh and a base' => ['<meta http-equiv=refresh content="1;url=//x"><base href=//x/>', '', 'base'],
            'addresses in attributes' => [
                '<p srcset=//x ping=//x background=//x>a</p><a href=//x ping=//x>b</a><button formaction=//x>c</button>',
                '<p>a</p><a>b</a><button type="button">c</button>',
                'ping',
            ],
            'fields that send or hide' => [
                '<input type=image src=//x><input type=PassWord><input type=file><input type=hidden name=a><form action=//x></form>',
                '<form></form>',
                'password',
            ],
            'a use of another address' => ['<svg><use href="//x#a"/></svg>', '<svg><use></use></svg>', 'use_address'],
            'a use with a second address' => [
                '<svg><symbol id="a"></symbol><use href="#a" xlink:href="//x#a"/></svg>',
                '<svg><symbol id="a"></symbol><use href="#a"></use></svg>',
                'use_href',
            ],
            'a program' => ['<script>fetch("//x")</script><p onclick="a()">a</p>', '<p>a</p>', 'onclick'],
            'svg that leads away' => [
                '<svg><a href=//x><text>a</text></a><image href=//x /><style>*{}</style><filter><feImage href=//x /></filter></svg>',
                '<svg></svg>',
                'image',
            ],
        ];
    }

    #[DataProvider('attacks')]
    public function test_nothing_that_loads_or_leads_is_left(string $html, string $body, string $told): void
    {
        $screen = $this->written($html);

        $this->assertSame($this->file($body), $screen->html);
        $this->assertNothingLeadsAway($screen);

        if ($told !== '') {
            $this->assertContains($told, array_merge(...$this->leftOut($screen)));
        }
    }

    public function test_a_part_value_and_a_placeholder_in_it_stay_words(): void
    {
        $screen = $this->written(
            '<journal-part src="s" count="&lt;/p&gt;&lt;link rel=prerender href=//x&gt;" other="{{ other }}"></journal-part>',
            parts: ['s' => '<p>{{ count }} {{ other }}</p>'],
        );

        $this->assertSame(
            $this->file('<p>&lt;/p&gt;&lt;link rel=prerender href=//x&gt; {{ other }}</p>'),
            $screen->html,
        );
    }

    public function test_a_link_built_from_css_does_not_end_the_style(): void
    {
        $screen = $this->written('<style>.a{content:"\3c /style>\3c link rel=prerender href=//x>"}</style>');

        $this->assertNothingLeadsAway($screen);
    }

    public function test_text_that_is_not_utf8_is_refused(): void
    {
        $this->assertRefused(NotShownReason::NotUtf8, "\xff\xfe<\0p\0>\0");
        $this->assertRefused(NotShownReason::NotUtf8, "<p>\xc3\x28</p>");
    }

    public function test_a_tag_hidden_in_a_japanese_charset_is_refused(): void
    {
        $hidden = "\x1b\$B".'<link/rel="Prerender"href="hTtps:eVil.Test">'."\x1b(B";

        $this->assertRefused(NotShownReason::ControlCharacter, '<meta charset=iso-2022-jp><p>'.$hidden.'</p>');
    }

    public function test_control_characters_are_refused_and_windows_line_ends_are_new_lines(): void
    {
        $this->assertRefused(NotShownReason::ControlCharacter, "<li\0nk>");
        $this->assertSame($this->file("<p>a\nb</p>"), $this->written("<p>a\r\nb</p>")->html);
    }

    public function test_an_empty_first_line_stays(): void
    {
        $screen = $this->written("<pre>\n\nx</pre><textarea>\n\ny</textarea>");

        $this->assertSame($this->file("<pre>\n\nx</pre><textarea readonly=\"readonly\">\n\ny</textarea>"), $screen->html);
    }

    public function test_fields_are_read_only_and_a_button_does_nothing(): void
    {
        $screen = $this->written('<input type=CHECKBOX checked><textarea></textarea><button type=submit>go</button>');

        $this->assertSame(
            $this->file(
                '<input type="checkbox" checked="" disabled="disabled"><textarea readonly="readonly"></textarea>'
                .'<button type="button">go</button>',
            ),
            $screen->html,
        );
    }

    public function test_elements_deeper_than_two_hundred_are_refused(): void
    {
        $this->assertRefused(NotShownReason::TooDeep, str_repeat('<div>', 201));
    }

    public function test_a_screen_larger_than_it_may_be_is_refused(): void
    {
        $this->assertRefused(NotShownReason::FileTooLarge, str_repeat('a', 5 * 1024 * 1024));

        $this->expectExceptionObject(new ScreenNotShown(NotShownReason::PageTooLarge));

        new ScreenWriter($this->shell())->write(new ScreenSource('', 1280, 20_001));
    }

    public function test_the_page_has_no_margin_of_its_own_and_a_margin_of_the_design_wins(): void
    {
        $screen = $this->written('<p>a</p>', styles: ['body{margin:20px}']);

        $this->assertStringContainsString(
            '<style media="all">@layer journal-page{body{margin:0}}</style><style>body{margin:20px}</style>',
            $screen->html,
        );
    }

    public function test_the_stylesheets_come_in_their_order_and_a_font_goes_inside(): void
    {
        $screen = $this->written(
            '<style>.c{color:red}</style>',
            styles: ['.a{color:blue}', '@font-face{font-family:f;src:url(fonts/a.woff2)}'],
            fonts: ['fonts/a.woff2' => 'wOF2'],
        );

        $this->assertStringContainsString(
            '<style>.a{color:blue}@font-face{font-family:f;src:url(data:font/woff2;base64,d09GMg==)}.c{color:red}</style>',
            $screen->html,
        );
    }

    public function test_a_shadow_of_the_design_system_keeps_the_first_values_of_its_properties(): void
    {
        $sheet = '@property --tw-shadow{syntax:"*";inherits:false;initial-value:0 0 #0000}'
            .'@property --tw-ring-shadow{syntax:"*";inherits:false;initial-value:0 0 #0000}'
            .'.shadow{--tw-shadow:0 1px 3px 0 #0000001a;box-shadow:var(--tw-ring-shadow),var(--tw-shadow)}';

        $screen = $this->written('<div class="shadow">a</div>', styles: [$sheet]);

        $this->assertStringContainsString(
            '<style>:root{--tw-shadow:0 0 #0000;--tw-ring-shadow:0 0 #0000}'
            .'.shadow{--tw-shadow:0 1px 3px 0 #0000001a;box-shadow:var(--tw-ring-shadow),var(--tw-shadow)}</style>',
            $screen->html,
        );

        $this->assertSame([], $screen->leftOut);
    }

    public function test_the_same_line_is_told_once_and_the_rest_is_counted(): void
    {
        $unknown = implode('', array_map(static fn (int $at): string => '<x'.$at.'></x'.$at.'>', range(1, 25)));
        $screen = $this->written('<link><link>'.$unknown);

        $this->assertCount(20, $screen->leftOut);
        $this->assertSame(['from_outside', 'link'], $this->leftOut($screen)[0]);
        $this->assertSame(6, $screen->more);
    }

    #[TestWith(['<use href="//x#a"></use>'])]
    #[TestWith(['<rect fill="url(//x#a)"/>'])]
    #[TestWith(['<use xlink:href="//x#a"></use>'])]
    #[TestWith(['<rect style="fill:url(//x#a)"/>'])]
    #[TestWith(['<symbol id="a"></symbol><use href="#a" xlink:href="//x#a"></use>'])]
    public function test_a_shape_names_nothing_elsewhere(string $shape): void
    {
        $screen = $this->written('<svg>'.$shape.'</svg>');

        $this->assertStringNotContainsString('//x', $screen->html);
    }

    public function test_the_hostile_screen_of_the_trial_leaves_nothing_that_loads(): void
    {
        $screen = $this->written((string) file_get_contents(__DIR__.'/fixtures/hostile.html'));

        $this->assertNothingLeadsAway($screen);
    }

    /**
     * @param  NotShownReason  $reason
     * @param  string  $html
     * @return void
     */
    private function assertRefused(NotShownReason $reason, string $html): void
    {
        try {
            $this->written($html);

            $this->fail('The screen was written.');
        } catch (ScreenNotShown $refusal) {
            $this->assertSame($reason, $refusal->reason);
        }
    }

    /**
     * Every `<` begins a tag of the list, no attribute loads or leads, and the only address in the style is a shape.
     */
    private function assertNothingLeadsAway(FinishedScreen $screen): void
    {
        $body = explode('<body>', $screen->html)[1];
        $names = [...ScreenList::HTML_ELEMENTS, ...ScreenList::SVG_ELEMENTS];

        preg_match_all('/<\/?([^\s>]*)([^>]*)>?/', substr($body, 0, -strlen('</body></html>')), $tags, PREG_SET_ORDER);

        foreach ($tags as [, $name, $attributes]) {
            $this->assertContains($name, $names);

            $this->assertDoesNotMatchRegularExpression(
                '/\s(?:on\w+|href="(?!#)|src\w*|action|formaction|ping|background|name|autofocus)(?:=|\s|$)/',
                preg_replace('/="[^"]*"/', '=""', $attributes) ?? '',
            );
        }

        $style = explode('</style>', explode('<style>', $screen->html)[1])[0];

        $this->assertDoesNotMatchRegularExpression('/<(?!\s)|@import|url\((?!#|data:font\/woff2;base64,)/', $style);
    }
}
