<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Still;

use Domain\Artifacts\Still\FinishedScreen;
use Domain\Artifacts\Still\NotShownReason;
use Domain\Artifacts\Still\PlayShell;
use Domain\Artifacts\Still\PlaySource;
use Domain\Artifacts\Still\PlayWriter;
use Domain\Artifacts\Still\ScreenNotShown;
use Domain\Artifacts\Still\ScreenSource;
use Domain\Artifacts\Still\ScreenWriter;
use Domain\Artifacts\Support\ScreenBytesCheck;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PlayWriter::class)]
final class PlayWriterTest extends EngineTestCase
{
    use WritesScreens;

    public function test_one_file_holds_each_screen_with_its_own_style_beside_its_content(): void
    {
        $file = $this->played(new PlaySource(
            [
                'home' => '<style>.title{color:red}</style><h1 class="title">Home</h1>',
                'settings' => '<style>.title{color:blue}</style><h1 class="title">Settings</h1>',
            ],
            ['p{margin:0}'],
        ))->html;

        $home = '<template data-journal-screen="home"><style>.title{color:red}</style><h1 class="title">Home</h1>';

        $this->assertStringContainsString('<style>p{margin:0}</style><template', $file);
        $this->assertStringContainsString($home.'</template>', $file);
        $this->assertStringContainsString('<style>.title{color:blue}</style><h1', $file);
        $this->assertStringContainsString('<body><script>', $file);
        $this->assertTrue($this->check()->passesPlaying($file));
    }

    public function test_classic_scripts_and_event_attributes_stay_as_written_and_fields_can_be_used(): void
    {
        $code = 'if (1 < 2 && "</template>") { document.title = "<b>"; }';

        $screen = '<button id="go" onclick="go(1 < 2)" data-screen="b">Go</button><input type="text">'
            .'<script type="text/javascript" id="x">'.$code.'</script>';

        $file = $this->played(new PlaySource(['a' => $screen]))->html;

        $this->assertStringContainsString('onclick="go(1 &lt; 2)"', $file);
        $this->assertStringContainsString('<input type="text"><script>'.$code.'</script></template>', $file);
        $this->assertTrue($this->check()->passesPlaying($file));
    }

    #[TestWith(['<script type="module">1</script>'])]
    #[TestWith(['<script type="importmap">{}</script>'])]
    #[TestWith(['<svg><script>alert(1)</script></svg>'])]
    #[TestWith(['<script type="speculationrules">{}</script>'])]
    #[TestWith(['<script src="https://far.example/a.js"></script>'])]
    #[TestWith(['<script>var a = "<!--<script>"</script></script>'])]
    public function test_a_script_that_is_not_a_classic_one_of_the_screen_is_left_out(string $script): void
    {
        $screen = $this->played(new PlaySource(['a' => '<p>a</p>'.$script]));

        $this->assertStringNotContainsString('far.example', $screen->html);
        $this->assertSame(1, substr_count($screen->html, '<script>'));
        $this->assertNotSame([], $screen->leftOut);
    }

    public function test_what_loads_or_leads_is_left_out_as_in_a_still_screen(): void
    {
        $screen = $this->played(new PlaySource([
            'a' => '<link rel="preconnect" href="//x"><meta http-equiv="refresh" content="0;url=//x">'
                .'<iframe src="//x"></iframe><a href="//x">a</a><form action="//x"><input type="password"></form>',
        ]))->html;

        $this->assertStringContainsString('<style></style><a>a</a><form></form></template>', $screen);
    }

    public function test_a_link_to_a_place_in_the_screen_keeps_it_only_when_played(): void
    {
        $screen = '<a href="#terms">Terms</a><a href="#">Top</a><h2 id="terms">Terms</h2>';

        $file = $this->played(new PlaySource(['a' => $screen]))->html;

        $this->assertStringContainsString('<a href="#terms">Terms</a><a>Top</a>', $file);
        $this->assertTrue($this->check()->passesPlaying($file));

        $still = new ScreenWriter($this->shell())->write(new ScreenSource($screen, 800))->html;

        $this->assertStringContainsString('<a>Terms</a>', $still);
    }

    public function test_a_link_to_a_screen_names_it_only_when_played(): void
    {
        $screen = '<a href="screen:done">Pay</a>';

        $file = $this->played(new PlaySource([
            'a' => $screen,
            'done' => '<p>Paid</p>',
        ]))->html;

        $this->assertStringContainsString('<a data-screen="done">Pay</a>', $file);
        $this->assertTrue($this->check()->passesPlaying($file));

        $still = new ScreenWriter($this->shell())->write(new ScreenSource($screen, 800));

        $this->assertStringContainsString('<a>Pay</a>', $still->html);
        $this->assertSame([], $still->leftOut);
    }

    public function test_a_link_to_another_artifact_names_it_only_when_played(): void
    {
        $screen = '<a href="artifact:01arz3ndektsv4rrffq69g5fav/home">Desk</a>';

        $file = $this->played(new PlaySource(['a' => $screen]))->html;

        $this->assertStringContainsString('<a data-artifact="01arz3ndektsv4rrffq69g5fav/home">Desk</a>', $file);
        $this->assertTrue($this->check()->passesPlaying($file));
        $this->assertStringContainsString(
            '<a>Desk</a>',
            new ScreenWriter($this->shell())->write(new ScreenSource($screen, 800))->html,
        );
    }

    public function test_a_file_of_too_much_is_refused(): void
    {
        $screen = '<p>'.str_repeat('a', 2 * 1024 * 1024).'</p>';

        $this->expectExceptionObject(new ScreenNotShown(NotShownReason::FileTooLarge));

        $this->played(new PlaySource([
            'a' => $screen,
            'b' => $screen,
            'c' => $screen,
        ]));
    }

    private function played(PlaySource $source): FinishedScreen
    {
        $shell = new PlayShell(
            File::get(__DIR__.'/../../resources/still/play.html'),
            File::get(__DIR__.'/../../resources/still/play.js'),
        );

        return new PlayWriter($this->shell(), $shell)->write($source);
    }

    private function check(): ScreenBytesCheck
    {
        return $this->app->make(ScreenBytesCheck::class);
    }
}
