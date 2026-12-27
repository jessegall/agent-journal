<?php

declare(strict_types=1);

namespace Tests\Engine\Parsing;

use App\Engine\Parsing\MatchRemover;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MatchRemover::class)]
final class MatchRemoverTest extends EngineTestCase
{
    public function test_every_match_is_removed_as_a_replacement_with_nothing_would(): void
    {
        $samples = [
            ['/\D/', 'a1b2c3'],
            ['/Id$/', 'projectId'],
            ['#^[a-z+]+://#i', 'https://example.org/repo'],
            ['/(?<=[a-z])(Of|For)$/', 'nameOf'],
            ['/\x1b\[[0-9;?]*[A-Za-z]/', "\x1b[31mred\x1b[0m"],
        ];

        foreach ($samples as [$pattern, $text]) {
            $this->assertSame(
                (string) preg_replace($pattern, implode([]), $text),
                MatchRemover::remove($pattern, $text),
            );
        }
    }
}
