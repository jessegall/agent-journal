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
    #[TestWith(['{"a":"https://example.com","b":"ada@example.com"}', '{"a":"https://example.com","b":"ada@example.com"}'])]
    public function test_everything_between_the_scheme_and_the_server_of_an_address_is_masked(
        string $text,
        string $masked,
    ): void {
        $this->assertSame($masked, SensitiveTextMasker::mask($text));
    }
}
