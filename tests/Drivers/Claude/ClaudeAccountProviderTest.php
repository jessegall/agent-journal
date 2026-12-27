<?php

declare(strict_types=1);

namespace Tests\Drivers\Claude;

use App\Drivers\Claude\ClaudeAccountProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ClaudeAccountProvider::class)]
final class ClaudeAccountProviderTest extends EngineTestCase
{
    private const string ADDRESS = 'https://claude.ai/oauth/authorize?code=true&client_id=fake';

    public function test_the_address_is_found_in_a_coloured_prompt(): void
    {
        $challenge = new ClaudeAccountProvider()->signIn()->challengeIn("\e[2K\e[1mOpen:\e[0m\r\n\e[34m".self::ADDRESS."\e[0m\r\n");

        $this->assertSame(self::ADDRESS, $challenge->get()->url);
        $this->assertTrue($challenge->get()->code->isEmpty());
    }

    public function test_a_prompt_without_the_address_gives_no_challenge(): void
    {
        $this->assertTrue(new ClaudeAccountProvider()->signIn()->challengeIn("\e[1mStarting\e[0m")->isEmpty());
    }

    #[TestWith(['sk-ant-oat01-FAKE_fake-1', null, 'sk-ant-oat01-FAKE_fake-1'], 'a setup token')]
    #[TestWith(['sk-ant-oat01-FAKE_fake-1', 'renews-it', ''], 'a login that is renewed')]
    #[TestWith(['sk-ant-api03-FAKE', null, ''], 'another key')]
    #[TestWith(["sk-ant-oat01-FAKE\nheader", null, ''], 'a token with more behind it')]
    public function test_only_a_long_lived_token_signs_in_on_another_machine(
        string $token,
        string|null $refreshToken,
        string $expected,
    ): void {
        $login = json_encode(['claudeAiOauth' => [
            'accessToken' => $token,
            'refreshToken' => $refreshToken,
        ]]);

        $this->assertSame($expected, new ClaudeAccountProvider()->signIn()->setupTokenIn((string) $login)->getOrElse(''));
    }

    #[TestWith([''])]
    #[TestWith(['no json'])]
    #[TestWith(['{"token":"a-fake-login"}'])]
    public function test_a_login_of_another_shape_has_no_long_lived_token(string $login): void
    {
        $this->assertTrue(new ClaudeAccountProvider()->signIn()->setupTokenIn($login)->isEmpty());
    }

    public function test_it_names_the_instruction_files_its_driver_reads(): void
    {
        $files = new ClaudeAccountProvider()->files()->instructionFiles();

        $this->assertSame(['CLAUDE.md', '.claude/CLAUDE.md'], $files->files);
        $this->assertTrue($files->readsEveryFile);
        $this->assertSame(4, $files->importDepth);
    }

    public function test_it_names_its_own_flag_that_skips_permission_questions(): void
    {
        $this->assertSame('--dangerously-skip-permissions', new ClaudeAccountProvider()->skipPermissionsFlag()->get());
        $this->assertSame('--dangerously-skip-permissions', new ClaudeAccountProvider()->skipFlagWhen(true)->get());
        $this->assertTrue(new ClaudeAccountProvider()->skipFlagWhen(false)->isEmpty());
    }

    public function test_it_names_its_own_flag_that_keeps_an_agent_from_the_web(): void
    {
        $this->assertSame('--disallowedTools=WebFetch,WebSearch', new ClaudeAccountProvider()->webFlagWhen(false)->get());
        $this->assertTrue(new ClaudeAccountProvider()->webFlagWhen(true)->isEmpty());
    }
}
