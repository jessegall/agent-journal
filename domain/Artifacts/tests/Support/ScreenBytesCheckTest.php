<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use Domain\Artifacts\Still\ScreenShell;
use Domain\Artifacts\Still\ScreenSource;
use Domain\Artifacts\Still\ScreenWriter;
use Domain\Artifacts\Support\ScreenBytesCheck;
use PHPUnit\Framework\Attributes\DataProvider;
use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ScreenBytesCheck::class)]
final class ScreenBytesCheckTest extends EngineTestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function spoiled(): array
    {
        return [
            'a link' => ['<link rel=prerender href=//x>', ''],
            'a script' => ['<script></script>', ''],
            'an attribute that is not listed' => ['<p onclick="a()">a</p>', ''],
            'an address on an element' => ['<p href="//x">a</p>', ''],
            'a use of another address' => ['<svg><use href="//x#a"></use></svg>', ''],
            'a url in an attribute of style' => ['<p style="a:url(//x)">a</p>', ''],
            'an escaped url in an attribute' => ['<p style="a:\75 rl(//x)">a</p>', ''],
            'an unclosed tag' => ['<p', ''],
            'a comment' => ['<!-- a -->', ''],
            'a url in the style' => ['', 'a{b:url(//x)}'],
            'a quoted url in the style' => ['', 'a{b:url("//x")}'],
            'an import' => ['', '@import "//x";'],
            'an image set' => ['', 'a{b:image-set("//x" 1x)}'],
            'an escaped letter' => ['', 'a{b:\75 rl(//x)}'],
            'a tag in the style' => ['', 'a{content:"<link>"}'],
            'a second style' => ['', '</style><link href=//x><style>'],
        ];
    }

    #[DataProvider('spoiled')]
    public function test_a_file_a_container_should_not_have_written_does_not_pass(string $body, string $css): void
    {
        $this->assertFalse($this->check()->passes($this->shell()->around($body, '1280', $css)));
    }

    public function test_what_the_writer_writes_passes(): void
    {
        $screen = new ScreenWriter($this->shell())->write(new ScreenSource(
            '<div class="a" data-x="&lt;" style="color:red;background:url(#f)">a<br></div>'
            .'<input type="checkbox"><button>go</button><pre>x</pre>'
            .'<svg viewBox="0 0 1 1"><defs><linearGradient id="f"></linearGradient></defs><rect fill="url(#f)"/></svg>',
            1280,
            800,
            [
                '@font-face{font-family:f;src:url(fonts/a.woff2)}.a::after{content:"url(x) @import <"}@media (width<600px){a{b:c}}',
            ],
            fonts: ['fonts/a.woff2' => 'wOF2'],
        ));

        $this->assertTrue($this->check()->passes($screen->html));
    }

    public function test_bytes_that_are_not_utf8_or_not_the_fixed_lines_do_not_pass(): void
    {
        $file = $this->shell()->around('<p>a</p>', '1280');

        $this->assertFalse($this->check()->passes($file."\xff"));
        $this->assertFalse($this->check()->passes(substr($file, 1)));
        $this->assertFalse($this->check()->passes($file.'<p></p>'));
        $this->assertFalse($this->check()->passes(substr($file, 0, -10)));
    }

    /**
     * @return ScreenBytesCheck
     */
    private function check(): ScreenBytesCheck
    {
        return app(ScreenBytesCheck::class);
    }

    private function shell(): ScreenShell
    {
        return new ScreenShell(File::get(__DIR__.'/../../resources/still/shell.html'));
    }
}
