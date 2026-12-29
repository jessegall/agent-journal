<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Still;

use Domain\Artifacts\Still\LeftOut;
use Domain\Artifacts\Still\StyleReader;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StyleReader::class)]
final class StyleReaderTest extends EngineTestCase
{
    private const string LINK = '\3c /style>\3c link rel=prerender href=//x>';

    /**
     * @return array<string, array{string}>
     */
    public static function endings(): array
    {
        $link = self::LINK;

        return [
            'in a string' => ['.a{content:"'.$link.'"}'],
            'in a font name' => ['.a{font-family:"'.$link.'"}'],
            'in a class name' => ['.'.'\3c \2f style\3e {color:red}'],
            'in a keyframes name' => ['@keyframes \3c \2f style{from{opacity:0}}'],
            'in a custom property' => [':root{--x:'.$link.'}'],
            'in a name without quotes' => ['.a{font-family:\3c \2f style}'],
            'raw in a string' => ['.a{content:"</style><link href=//x>"}'],
            'raw in a comment' => ['.a{/*</style><link href=//x>*/color:red}'],
            'raw in the open' => ['.a{--x:</style><link href=//x>}'],
            'in an address of a shape' => ['.a{fill:url(#\3c /style)}'],
        ];
    }

    #[DataProvider('endings')]
    public function test_no_tag_begins_inside_the_css(string $css): void
    {
        $written = $this->reader()->stylesheet($css);

        $this->assertDoesNotMatchRegularExpression('/<(?! )/', $written);
        $this->assertSame($written, $this->reader()->stylesheet($written));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function comparisons(): array
    {
        return [
            'smaller than' => ['@media (width<600px){a{b:c}}', '@media (width< 600px){a{b:c}}'],
            'smaller or the same' => ['@media (width <= 600px){a{b:c}}', '@media (600px >= width){a{b:c}}'],
            'between' => ['@media (400px<=width<700px){a{b:c}}', '@media (700px > width >= 400px){a{b:c}}'],
            'larger' => ['@container (width>=600px){a{b:c}}', '@container (width>=600px){a{b:c}}'],
        ];
    }

    #[DataProvider('comparisons')]
    public function test_a_comparison_still_works(string $css, string $written): void
    {
        $this->assertSame($written, $this->reader()->stylesheet($css));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function addresses(): array
    {
        return [
            'an escaped url' => ['a{b:\75 rl(//x)}'],
            'an escaped scheme' => ['a{b:url(\68 ttps://x)}'],
            'a quoted url' => ['a{b:url("https://x")}'],
            'an escaped import' => ['@\69mport "//x";'],
            'image-set' => ['a{b:image-set("//x" 1x)}'],
            'a prefixed image-set' => ['a{b:-webkit-image-set("//x" 1x)}'],
            'src' => ['a{b:src("//x")}'],
            'cross-fade' => ['a{b:cross-fade("//x", "//y")}'],
            'a url in a custom property' => ['a{--u:url(//x);background:var(--u)}'],
            'a url in a block of a custom property' => ['a{--u:{url(//x)}}'],
            'a font from outside' => ['@font-face{font-family:f;src:url(//x)}'],
            'a property rule' => ['@property --x{syntax:"*";inherits:false;initial-value:url(//x)}'],
            'a cursor' => ['a{cursor:url(//x),auto}'],
            'a paint server elsewhere' => ['a{fill:url(//x#a)}'],
            'a data the author wrote' => ['@font-face{src:url(data:font/woff2;base64,AAAA)}'],
            'ends inside a string' => ['a{b:url("//x'],
            'ends inside a comment' => ['a{b:url(//x);/*'],
            'ends inside a block' => ['@media screen{a{background:url(//x'],
            'an address with a space' => ['a{b:url(//x y)}'],
            'behaviour' => ['a{behavior:url(#x);-moz-binding:url(#y)}'],
        ];
    }

    #[DataProvider('addresses')]
    public function test_no_address_is_left(string $css): void
    {
        $written = $this->reader()->stylesheet($css);

        $this->assertDoesNotMatchRegularExpression('/\/\/|@import|image|src\(|cross-fade|data:|behavior|binding/i', $written);
    }

    public function test_the_shape_of_a_screen_and_a_font_of_the_version_stay(): void
    {
        $written = $this->reader()->stylesheet('a{fill:url("#fade")}@font-face{src:url("fonts/a.woff2")}');

        $this->assertSame('a{fill:url(#fade)}@font-face{src:url(data:font/woff2;base64,d09GMg==)}', $written);
    }

    public function test_what_is_still_open_is_closed_where_the_file_ends(): void
    {
        $this->assertSame('@media screen{a{content:"b"}}', $this->reader()->stylesheet('@media screen{a{content:"b'));
        $this->assertSame('a{width:calc(1px)}', $this->reader()->stylesheet('a{width:calc(1px'));
    }

    public function test_a_stylesheet_cannot_make_a_shape_draw_another(): void
    {
        $leftOut = new LeftOut();
        $written = new StyleReader($leftOut)->stylesheet('path{marker-end:url(#m);marker:var(--m);clip-path:url(#c);d:path("M0")}');

        $this->assertSame('path{}', $written);
        $this->assertNotEmpty($leftOut->notes());
    }

    public function test_usual_css_stays_as_it_was(): void
    {
        $css = 'a:hover>b[data-x="1"],.c::after{margin:-1.5em 0!important;color:rgb(0 0 0/50%);--y:}'
            .'@layer a,b;@supports (display:grid){@keyframes k{50%{transform:translate(1px,2px)}}}';

        $this->assertSame($css, $this->reader()->stylesheet($css));
    }

    /**
     * @return StyleReader
     */
    private function reader(): StyleReader
    {
        return new StyleReader(new LeftOut(), ['fonts/a.woff2' => 'wOF2']);
    }
}
