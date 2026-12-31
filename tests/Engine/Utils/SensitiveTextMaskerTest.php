<?php

declare(strict_types=1);

namespace Tests\Engine\Utils;

use App\Engine\Utils\SensitiveTextMasker;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SensitiveTextMasker::class)]
final class SensitiveTextMaskerTest extends EngineTestCase
{
    #[TestWith(['https://KEY@git.example.com/a/b', 'https://•••@git.example.com/a/b'])]
    #[TestWith(['https://me:key@git.example.com/a/b', 'https://•••@git.example.com/a/b'])]
    #[TestWith(['https://me@example.com:p@ss@git.example.com/a/b', 'https://•••@git.example.com/a/b'])]
    #[TestWith([
        '{"a":"https://example.com","b":"ada@example.com"}',
        '{"a":"https://example.com","b":"ada@example.com"}',
    ])]
    public function test_everything_between_the_scheme_and_the_server_of_an_address_is_masked(
        string $text,
        string $masked,
    ): void {
        $this->assertSame($masked, SensitiveTextMasker::mask($text));
    }

    public function test_a_long_random_key_is_masked_and_the_name_of_a_setting_stays(): void
    {
        $values = [
            'key' => str_repeat('a1', 32),
            'setting' => ['key' => 'presence.offline_after_minutes'],
        ];

        $this->assertSame(
            ['key' => SensitiveTextMasker::MASK, 'setting' => ['key' => 'presence.offline_after_minutes']],
            SensitiveTextMasker::maskValues($values),
        );
    }

    #[TestWith(['loginKey'])]
    #[TestWith(['journal-machine-mark'])]
    public function test_what_names_a_machine_or_opens_a_sign_in_is_masked(string $name): void
    {
        $this->assertSame([$name => SensitiveTextMasker::MASK], SensitiveTextMasker::maskValues([$name => 'abc123']));
    }
}
