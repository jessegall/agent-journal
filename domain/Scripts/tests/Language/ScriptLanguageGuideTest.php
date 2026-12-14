<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Language;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Language\Grammar\ScriptParser;
use Domain\Scripts\Language\ScriptLanguageGuide;
use Domain\Scripts\Language\ScriptValidator;
use Override;
use Tests\Engine\Fixtures\EchoKeyword;
use Tests\Engine\Fixtures\EchoWordsDomain;

#[Tests(ScriptLanguageGuide::class)]
final class ScriptLanguageGuideTest extends EngineTestCase
{
    public function test_the_example_in_the_guide_is_a_script_that_runs(): void
    {
        $matched = preg_match('/^USE .*?^END$/ms', ScriptLanguageGuide::text(), $example);

        $parsed = ScriptParser::parse($example[0]);

        ScriptValidator::validate($parsed);

        $this->assertSame(1, $matched);
        $this->assertCount(1, $parsed->handlers);
    }

    public function test_a_word_a_test_domain_adds_stands_in_the_guide_with_its_help(): void
    {
        $this->assertStringContainsString(EchoKeyword::words(), ScriptLanguageGuide::text());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [
            EchoWordsDomain::class,
        ];
    }
}
