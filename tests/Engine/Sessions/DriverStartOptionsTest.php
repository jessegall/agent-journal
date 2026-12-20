<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\Model;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Options\None;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;

#[EngineTest(DriverStartOptions::class)]
final class DriverStartOptionsTest extends EngineTestCase
{
    public function test_the_checked_drivers_are_named_once_sorted_before_the_prompt(): void
    {
        $prompt = $this->start()->withDriverImage($this->receipt(['rg', 'python3']))->promptWithCommands('Hello');

        $available = __('core.prompts.commands_available', ['names' => 'python3, rg']);

        $this->assertSame($available.PHP_EOL.PHP_EOL.'Hello', $prompt);
    }

    public function test_an_image_with_no_checked_drivers_says_so(): void
    {
        $prompt = $this->start()->withDriverImage($this->receipt([]))->promptWithCommands('Hello');

        $this->assertStringStartsWith(__('core.prompts.no_commands'), $prompt);
    }

    public function test_a_turn_on_no_image_sends_the_prompt_as_it_came(): void
    {
        $this->assertSame('Hello', $this->start()->promptWithCommands('Hello'));
    }

    /**
     * A start of an agent's turn.
     */
    private function start(): DriverStartOptions
    {
        return new DriverStartOptions(
            'actor-1',
            Model::Haiku,
            '/projects/scratch',
            'session-1',
            accountId: None::create(),
            effort: None::create(),
            resumedSessionId: None::create(),
        );
    }

    /**
     * The receipt of an image that offers the checked commands.
     *
     * @param  list<string>  $commands
     * @return DriverImageData
     */
    private function receipt(array $commands): DriverImageData
    {
        return DriverImageData::from([
            'selectionDigest' => 'selection-1',
            'providerDigest' => 'provider-1',
            'machine' => 'machine-1',
            'platform' => 'linux/arm64',
            'imageDigest' => 'sha256:image',
            'proofDigest' => 'proof-1',
            'commands' => $commands,
        ]);
    }
}
