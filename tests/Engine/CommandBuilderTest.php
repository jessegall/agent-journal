<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Bus\CommandBuilder;
use App\Engine\Bus\Contracts\CommandInput;
use App\Engine\Bus\Exceptions\CommandValueMissing;
use App\Engine\Bus\Exceptions\InternalCommandRefused;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Override;
use Spatie\LaravelData\Data;
use Tests\Fixtures\CommandBuilder\PaintColour;
use Tests\Fixtures\CommandBuilder\PaintCommand;

#[EngineTest(CommandBuilder::class)]
final class CommandBuilderTest extends EngineTestCase
{
    private const array DATA = ['body' => 'Hello'];

    public function test_each_value_is_taken_by_its_name_and_a_data_is_filled_by_its_class(): void
    {
        $input = self::inputOf(['inboxId' => 'i1', 'repliesToMessageId' => 'm1']);

        $command = new CommandBuilder()->build(CreateMessageCommand::class, $input);

        $this->assertInstanceOf(CreateMessageCommand::class, $command);
        $this->assertSame(['i1', 'm1'], [$command->inboxId, $command->repliesToMessageId->get()]);
        $this->assertEquals(CreateMessageData::from(self::DATA), $command->data);
    }

    public function test_an_option_that_was_left_out_or_sent_empty_is_none(): void
    {
        $leftOut = new CommandBuilder()->build(CreateMessageCommand::class, self::inputOf(['inboxId' => 'i1']));

        $empty = new CommandBuilder()->build(CreateMessageCommand::class, self::inputOf([
            'inboxId' => 'i1',
            'repliesToMessageId' => '',
        ]));

        $this->assertTrue($leftOut->repliesToMessageId->isEmpty());
        $this->assertTrue($empty->repliesToMessageId->isEmpty());
    }

    public function test_a_sent_value_becomes_the_case_of_its_enum(): void
    {
        $command = new CommandBuilder()->build(PaintCommand::class, self::inputOf([
            'wallId' => 'w1',
            'colour' => 'blue',
        ]));

        $this->assertSame(PaintColour::Blue, $command->colour);
    }

    public function test_a_value_the_command_needs_and_nobody_sent_is_refused(): void
    {
        $this->assertThrows(
            static fn () => new CommandBuilder()->build(CreateMessageCommand::class, self::inputOf([])),
            CommandValueMissing::class,
        );
    }

    public function test_a_command_only_the_journal_runs_is_never_built_from_input(): void
    {
        $this->assertThrows(
            static fn () => new CommandBuilder()->build(RecordHookCallCommand::class, self::inputOf([])),
            InternalCommandRefused::class,
        );
    }

    /**
     * An input that sent the values, by the names of the command.
     *
     * @param  array<string, string>  $values
     * @return CommandInput
     */
    private static function inputOf(array $values): CommandInput
    {
        return new readonly class($values, self::DATA) implements CommandInput
        {
            /**
             * @param  array<string, string>  $values
             * @param  array<string, string>  $data
             */
            public function __construct(private array $values, private array $data) {}

            #[Override]
            public function valueFor(ReflectedParameter $parameter): mixed
            {
                return $this->values[$parameter->name()] ?? null;
            }

            #[Override]
            public function dataOf(string $class): Data
            {
                return $class::from($this->data);
            }
        };
    }
}
