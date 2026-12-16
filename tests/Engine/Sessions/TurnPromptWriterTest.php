<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\Model;
use App\Engine\Drivers\Data\ProgramImageData;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Sessions\TurnPromptWriter;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use PhpOption\None;

#[EngineTest(TurnPromptWriter::class)]
final class TurnPromptWriterTest extends EngineTestCase
{
    public function test_the_checked_programs_are_named_once_sorted_before_the_prompt(): void
    {
        $prompt = new TurnPromptWriter()->promptFor($this->start()->withProgramImage($this->receipt([
            'rg',
            'python3',
        ])), 'Hello');

        $available = __('core.programs.available', ['names' => 'python3, rg']);

        $this->assertSame($available.PHP_EOL.PHP_EOL.'Hello', $prompt);
    }

    public function test_an_image_with_no_checked_programs_says_so(): void
    {
        $prompt = new TurnPromptWriter()->promptFor($this->start()->withProgramImage($this->receipt([])), 'Hello');

        $this->assertStringStartsWith(__('core.programs.none'), $prompt);
    }

    public function test_a_turn_on_no_image_sends_the_prompt_as_it_came(): void
    {
        $this->assertSame('Hello', new TurnPromptWriter()->promptFor($this->start(), 'Hello'));
    }

    /**
     * A start of an agent's turn.
     */
    private function start(): DriverStartOptions
    {
        return new DriverStartOptions(
            'actor-1',
            None::create(),
            Model::Haiku,
            None::create(),
            '/projects/scratch',
            None::create(),
            'session-1',
        );
    }

    /**
     * The receipt of an image that offers the checked programs.
     *
     * @param  list<string>  $programs
     * @return ProgramImageData
     */
    private function receipt(array $programs): ProgramImageData
    {
        return ProgramImageData::from([
            'selectionDigest' => 'selection-1',
            'providerDigest' => 'provider-1',
            'machine' => 'machine-1',
            'platform' => 'linux/arm64',
            'imageDigest' => 'sha256:image',
            'proofDigest' => 'proof-1',
            'programs' => $programs,
        ]);
    }
}
