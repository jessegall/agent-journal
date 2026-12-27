<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Engine\Sessions\MessageKeyFilter;
use App\Engine\Utils\SensitiveTextMasker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MessageKeyFilter::class)]
final class MessageKeyFilterTest extends EngineTestCase
{
    public function test_a_text_with_the_key_of_a_known_service_is_not_allowed_and_one_about_keys_is(): void
    {
        $rest = str_repeat('a1B2', 6);

        foreach (['ghp_', 'gho_', 'ghu_', 'ghs_', 'ghr_', 'github_pat_', 'glpat-', 'sk-', 'sk_live_'] as $start) {
            $this->assertFalse(MessageKeyFilter::allows($start.$rest), $start);
            $this->assertSame('key '.SensitiveTextMasker::MASK, SensitiveTextMasker::mask("key {$start}{$rest}"), $start);
        }

        $this->assertTrue(MessageKeyFilter::allows('A key starts with ghp_ or sk- and is long.'));
        $this->assertTrue(MessageKeyFilter::allows('resources/disk-usage-and-cleanup-page.vue'));
        $this->assertFalse(MessageKeyFilter::allows("token=sk-{$rest}"));
    }
}
