<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Jobs;

use App\Engine\Options\Some;
use Domain\Artifacts\Dto\ReleasePlay;
use Domain\Artifacts\Still\PlayShell;
use Domain\Artifacts\Still\PlaySource;
use Domain\Artifacts\Still\PlayWriter;
use Domain\Artifacts\Still\ScreenMode;
use Domain\Artifacts\Support\ReleaseIntegrity;
use Domain\Artifacts\Support\ReleaseManifest;
use Domain\Artifacts\Support\ScreenBytesCheck;
use Domain\Artifacts\Tests\Still\WritesScreens;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReleasePlay::class)]
final class MakePlayableReleaseTest extends EngineTestCase
{
    use SharesByLink;
    use WritesScreens;

    public function test_the_public_playing_file_keeps_scripts_and_screens_and_names_no_record(): void
    {
        $shell = new PlayShell(
            File::get(__DIR__.'/../../resources/still/play-public.html'),
            File::get(__DIR__.'/../../resources/still/play-public.js'),
        );
        $writer = new PlayWriter($this->shell(), $shell, ScreenMode::Published);

        $file = $writer->write(new PlaySource([
            'one' => '<a href="screen:two">Next</a><a href="artifact:01mb0000000000000000000000">Other</a>'
                .'<p data-artifact="01mb0000000000000000000000">Typed</p><script>document.title = "x"</script>',
            'two' => '<p>Two</p>',
        ]))->html;

        $this->assertStringContainsString('data-screen="two"', $file);
        $this->assertStringContainsString('document.title = "x"', $file);
        $this->assertStringNotContainsString('01mb0000000000000000000000', $file);
        $this->assertStringNotContainsString('data-artifact="', $file);
        $this->assertTrue(app(ScreenBytesCheck::class)->passesPublicPlaying($file));
        $this->assertFalse(app(ScreenBytesCheck::class)->passesPublicPlaying(str_replace('<p>Two', '<p data-artifact="x">Two', $file)));
        $this->assertFalse(app(ScreenBytesCheck::class)->passesPlaying($file));
    }

    public function test_a_copy_of_an_interactive_design_holds_the_playing_file_and_another_byte_changes_what_is_approved(): void
    {
        Storage::fake('artifacts');
        Storage::fake('artifact-releases');

        $this->signIn($this->actor());
        $this->lease();

        $release = $this->readyRelease($this->playableArtifact());
        $file = (string) Storage::disk('artifact-releases')->get("{$release->id}/play");
        $manifest = app(ReleaseManifest::class);

        $this->assertEquals(new Some(ReleasePlay::of($file)), $release->play());
        $this->assertTrue(app(ReleaseIntegrity::class)->isIntact($release));
        $this->assertNotSame(
            $manifest->of($release->asResource(), [], new Some(ReleasePlay::of($file))),
            $manifest->of($release->asResource(), [], new Some(ReleasePlay::of("{$file} "))),
        );

        Storage::disk('artifact-releases')->put("{$release->id}/play", "{$file} ");

        $this->assertFalse(app(ReleaseIntegrity::class)->isIntact($release));
    }
}
