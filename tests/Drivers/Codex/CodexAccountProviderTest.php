<?php

declare(strict_types=1);

namespace Tests\Drivers\Codex;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;

#[Tests(CodexAccountProvider::class)]
final class CodexAccountProviderTest extends EngineTestCase
{
    private const string ADDRESS = 'https://auth.openai.com/codex/device';

    private const string CODE = 'FAKE-CODE1';

    public function test_the_address_and_the_code_are_found_in_a_coloured_prompt(): void
    {
        $challenge = new CodexAccountProvider()->loginChallengeIn("\e[94m".self::ADDRESS."\e[0m\n\n\e[94m".self::CODE."\e[0m\n");

        $this->assertSame(self::ADDRESS, $challenge->get()->url);
        $this->assertSame(self::CODE, $challenge->get()->code->get());
    }

    public function test_an_address_without_its_code_gives_no_challenge(): void
    {
        $this->assertTrue(new CodexAccountProvider()->loginChallengeIn(self::ADDRESS)->isEmpty());
    }
}
