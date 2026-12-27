<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * What becomes of a sign-in of Codex in the folder of a chat that is over, with made-up files.
 */
#[TestSubject('resources/terminal-drivers/codex/lib/sign-ins/codex.sh')]
final class CodexSignInScriptTest extends EngineTestCase
{
    private const string START = '2026-12-25T01:00:00.5Z';

    private const string RENEWED = '2026-12-25T03:00:00Z';

    /**
     * The home folder of the user, with the chat folder in it.
     */
    private string $home;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->home = sys_get_temp_dir().'/codex-sign-in-'.Str::random(8);

        File::ensureDirectoryExists("{$this->home}/.codex");
        File::ensureDirectoryExists("{$this->home}/server/chats/run");

        $this->beforeApplicationDestroyed(fn (): bool => File::deleteDirectory($this->home));
    }

    public function test_one_renewed_in_the_chat_goes_to_the_user_and_leaves_the_chat(): void
    {
        $renewed = $this->signIn(self::RENEWED);

        $this->writeSignInOfUser($this->signIn(self::START));
        $this->writeInChat($renewed);

        $this->assertTrue($this->release()->successful());
        $this->assertSame($renewed, $this->signInOfUser());
        $this->assertSame('0600', substr(sprintf('%o', fileperms("{$this->home}/.codex/auth.json")), -4));
        $this->assertFileDoesNotExist("{$this->home}/server/chats/run/auth.json");
        $this->assertSame(['auth.json'], array_values(array_diff((array) scandir("{$this->home}/.codex"), ['.', '..'])));
    }

    public function test_the_one_of_the_user_stays_when_they_signed_in_anew_or_renewed_it_later(): void
    {
        $newer = $this->signIn(self::RENEWED, signedInAt: 100);

        $this->writeSignInOfUser($newer);
        $this->writeInChat($this->signIn(self::START, signedInAt: 100));
        $this->assertTrue($this->release()->successful());
        $this->assertSame($newer, $this->signInOfUser());

        $anew = $this->signIn(self::START, signedInAt: 200);

        $this->writeSignInOfUser($anew);
        $this->writeInChat($this->signIn(self::RENEWED, signedInAt: 100));
        $this->assertTrue($this->release()->successful());
        $this->assertSame($anew, $this->signInOfUser());
    }

    public function test_one_of_another_account_or_user_or_a_broken_file_changes_nothing(): void
    {
        $signIn = $this->signIn(self::START);

        $this->writeSignInOfUser($signIn);

        $others = [
            $this->signIn(self::RENEWED, account: 'account-2'),
            $this->signIn(self::RENEWED, user: 'user-2'),
            $this->signIn(self::RENEWED, account: ''),
            '{"OPENAI_API_KEY": "made-up"}',
            '{"tokens": ',
        ];

        foreach ($others as $other) {
            $this->writeInChat($other);

            $this->assertSame('', $this->release()->output());
            $this->assertSame($signIn, $this->signInOfUser());
        }
    }

    public function test_it_stays_when_the_user_has_none_to_compare_it_with(): void
    {
        $this->writeInChat($this->signIn(self::RENEWED));

        $this->assertFalse($this->release()->successful());
        $this->assertFileExists("{$this->home}/server/chats/run/auth.json");
        $this->assertFileDoesNotExist("{$this->home}/.codex/auth.json");
    }

    public function test_a_link_goes_and_what_it_leads_to_stays(): void
    {
        $signIn = $this->signIn(self::START);

        $this->writeSignInOfUser($signIn);

        symlink("{$this->home}/.codex/auth.json", "{$this->home}/server/chats/run/auth.json");

        $this->assertTrue($this->release()->successful());
        $this->assertFalse(is_link("{$this->home}/server/chats/run/auth.json"));
        $this->assertSame($signIn, $this->signInOfUser());
    }

    public function test_the_file_of_the_user_is_found_from_a_chat_and_behind_a_link(): void
    {
        $renewed = $this->signIn(self::RENEWED);

        File::ensureDirectoryExists("{$this->home}/elsewhere");
        File::ensureDirectoryExists("{$this->home}/server/chats/other");
        File::put("{$this->home}/elsewhere/auth.json", $this->signIn(self::START));

        symlink('../elsewhere/auth.json', "{$this->home}/.codex/auth.json");
        symlink("{$this->home}/.codex/auth.json", "{$this->home}/server/chats/other/auth.json");

        $this->writeInChat($renewed);

        $this->assertTrue($this->release(['CODEX_HOME' => "{$this->home}/server/chats/other"])->successful());
        $this->assertSame($renewed, File::get("{$this->home}/elsewhere/auth.json"));
        $this->assertTrue(is_link("{$this->home}/.codex/auth.json"));
    }

    /**
     * Takes the sign-in out of the chat folder, as the end of a run and the round of the machine do.
     *
     * @param  array<string, string|false>  $environment
     * @return ProcessResult
     */
    private function release(array $environment = ['CODEX_HOME' => false]): ProcessResult
    {
        $script = base_path('resources/terminal-drivers/codex/lib/sign-ins/codex.sh');
        $line = '. "$1" && release_sign_in "$2"';

        return Process::env([
            'HOME' => $this->home,
            'JOURNAL_SERVER_FOLDER' => "{$this->home}/server",
            ...$environment,
        ])->run(['sh', '-uc', $line, 'sh', $script, "{$this->home}/server/chats/run"]);
    }

    private function signInOfUser(): string
    {
        return File::get("{$this->home}/.codex/auth.json");
    }

    private function writeSignInOfUser(string $signIn): void
    {
        File::put("{$this->home}/.codex/auth.json", $signIn);
    }

    private function writeInChat(string $signIn): void
    {
        File::put("{$this->home}/server/chats/run/auth.json", $signIn);
    }

    /**
     * A made-up sign-in as Codex writes it.
     */
    private function signIn(
        string $renewedAt,
        string $account = 'account-1',
        string $user = 'user-1',
        int $signedInAt = 100,
    ): string {
        $claims = [
            'auth_time' => $signedInAt,
            'https://api.openai.com/auth' => ['chatgpt_user_id' => $user],
        ];

        $payload = rtrim(strtr(base64_encode(json_encode($claims, JSON_THROW_ON_ERROR)), '+/', '-_'), '=');

        return json_encode([
            'tokens' => [
                'id_token' => "e30.{$payload}.c2ln",
                'refresh_token' => "made-up-{$renewedAt}",
                'account_id' => $account,
            ],
            'last_refresh' => $renewedAt,
        ], JSON_THROW_ON_ERROR);
    }
}
