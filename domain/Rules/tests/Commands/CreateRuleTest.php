<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Events\RuleCreated;
use Illuminate\Validation\ValidationException;

#[CommandTest(CreateRuleCommand::class)]
final class CreateRuleTest extends EngineTestCase
{
    private const string SAMPLE_WRITE_PLAIN_ENGLISH = 'Write plain English.';

    public function test_a_rule_gets_the_sequence_number(): void
    {
        $this->recordEvents();

        $authenticatedActorId = $this->actor()->getKey();

        $first = $this->dispatch(new CreateRuleCommand(CreateRuleData::from([
            'text' => self::SAMPLE_WRITE_PLAIN_ENGLISH,
        ])));

        $second = $this->dispatch(new CreateRuleCommand(CreateRuleData::from([
            'text' => self::SAMPLE_WRITE_PLAIN_ENGLISH,
        ])));

        $this->assertSame(self::SAMPLE_WRITE_PLAIN_ENGLISH, $first->text);
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(RuleCreated::class, fn (RuleCreated $event) => $event->number === $second->number);
    }

    public function test_a_blank_text_is_refused(): void
    {
        $this->actor();

        $command = new CreateRuleCommand(CreateRuleData::from(['text' => '  ']));

        $this->assertThrows(fn () => $this->dispatch($command), ValidationException::class);
        $this->assertDatabaseCount('rules', 0);
    }
}
