<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use Domain\Core\Agents\Support\OutputStreamingPrompt;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OutputStreamingPrompt::class)]
final class OutputStreamingPromptTest extends EngineTestCase
{
    #[TestWith(['vendor/bin/phpunit --no-progress', 'phpunit'])]
    #[TestWith(['pytest -q', 'pytest'])]
    #[TestWith(['go test ./...', 'go'])]
    #[TestWith(['npx jest', 'jest'])]
    #[TestWith(['mvn -q verify', 'maven'])]
    #[TestWith(['pytest 2>&1 | tail -5', 'tail'])]
    #[TestWith(['go test ./... | grep FAIL', 'filter'])]
    #[TestWith(['npm test > out.log', 'redirect'])]
    #[TestWith(['make check 2>&1', 'other'])]
    public function test_the_hint_names_what_lets_the_output_stream(string $command, string $hint): void
    {
        $this->assertSame(__("agents.prompts.process_silent.{$hint}"), OutputStreamingPrompt::promptHintOf($command));
    }
}
