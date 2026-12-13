<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Language;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Language\Grammar\ScriptParser;
use Domain\Scripts\Language\ScriptLanguageGuide;
use Domain\Scripts\Language\ScriptValidator;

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
}
