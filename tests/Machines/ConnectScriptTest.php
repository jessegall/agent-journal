<?php

declare(strict_types=1);

namespace Tests\Machines;

use Domain\Machines\Tests\Concerns\ConnectsMachines;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Process\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Runs the trust step of the script of a real line on a made-up Mac, whose screens and `security` only note what they got.
 */
#[TestSubject('domain/Machines/resources/terminal/connect.sh')]
final class ConnectScriptTest extends EngineTestCase
{
    use ConnectsMachines;

    private string $home;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->home = sys_get_temp_dir().'/journal-connect-'.Str::random(8);

        File::ensureDirectoryExists("{$this->home}/Library/Keychains");
        File::put("{$this->home}/Library/Keychains/login.keychain-db", '');

        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->home));
    }

    #[TestWith(['yes', true])]
    #[TestWith(['no', false])]
    public function test_the_certificate_is_trusted_only_after_the_user_chooses_to(string $accepts, bool $isTrusted): void
    {
        $this->trustOn($accepts);

        $question = json_decode(File::get("{$this->home}/asked"), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(__('machines.trust_title'), $question['title']);
        $this->assertSame(__('machines.trust'), $question['consequence']);
        $this->assertSame(__('machines.trust_accept'), $question['accept']);
        $this->assertSame(__('machines.trust_refuse'), $question['refuse']);
        $this->assertSame($isTrusted, File::exists("{$this->home}/ran"));

        if ($isTrusted) {
            $this->assertStringStartsWith('add-trusted-cert ', File::get("{$this->home}/ran"));
        }
    }

    /**
     * Runs the trust step of a new line's script, with the screen answered as named.
     */
    private function trustOn(string $accepts): void
    {
        $this->actor();
        $code = $this->offerMachine()->oneTimeCode()->get();
        $this->signOut();
        $script = (string) $this->get("/install/{$code}")->assertOk()->getContent();

        File::put("{$this->home}/script.sh", Str::beforeLast($script, 'main "$@"'));
        File::put("{$this->home}/trust.sh", <<<'SH'
            . "$HOME/script.sh"
            folder=$HOME
            machine_name=Tester
            run_screen_alone() {
                cp "$2" "$HOME/asked"
                [ "$ACCEPTS" = yes ]
            }
            uname() { printf 'Darwin\n'; }
            security() { printf '%s\n' "$*" >> "$HOME/ran"; }
            trust_journal_page certificate

            SH);

        $process = new Process(['sh', "{$this->home}/trust.sh"], $this->home, [
            'HOME' => $this->home,
            'JOURNAL_BUNDLE' => $this->home,
            'TMPDIR' => $this->home,
            'ACCEPTS' => $accepts,
        ]);

        $process->mustRun();
    }
}
