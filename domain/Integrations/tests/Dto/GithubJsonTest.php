<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dto;

use Domain\Integrations\Dto\GithubJson;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GithubJson::class)]
final class GithubJsonTest extends EngineTestCase
{
    #[TestWith(['{"a":{},"b":[],"c":"x/é"}'])]
    #[TestWith(['[{"id":1}]'])]
    #[TestWith(['"text"'])]
    #[TestWith(['null'])]
    public function test_it_is_written_as_it_was_read(string $text): void
    {
        $this->assertSame($text, GithubJson::read($text)->text());
    }

    public function test_only_a_record_is_one(): void
    {
        $this->assertTrue(GithubJson::read('{}')->record()->isDefined());

        foreach (['[]', '7', 'null', 'no json'] as $text) {
            $this->assertTrue(GithubJson::read($text)->record()->isEmpty(), $text);
        }
    }

    public function test_every_record_in_it_becomes_an_array(): void
    {
        $this->assertSame(['a' => [['b' => []]]], GithubJson::read('{"a":[{"b":{}}]}')->asArrays());
    }
}
