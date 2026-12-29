<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Bus\CommandBuilder;
use App\Engine\Bus\Contracts\CommandInput;
use App\Engine\Bus\Exceptions\CommandValueMissing;
use App\Engine\Bus\Exceptions\CommandValueUnfit;
use App\Engine\Reflection\ReflectedParameter;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\LaravelData\Data;
use Tests\Fixtures\CommandBuilder\PaintColour;
use Tests\Fixtures\CommandBuilder\PaintCommand;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CommandBuilder::class)]
final class CommandBuilderTest extends EngineTestCase
{
    /**
     * The body of the message the input sends.
     */
    private const string BODY = 'Hello';

    public function test_each_value_is_taken_by_its_name_and_a_data_is_filled_by_its_class(): void
    {
        $input = self::inputOf([
            'inboxId' => 'i1',
            'repliesToMessageId' => 'm1',
        ]);

        $command = new CommandBuilder()->build(CreateMessageCommand::class, $input);

        $this->assertInstanceOf(CreateMessageCommand::class, $command);
        $this->assertSame(['i1', 'm1'], [$command->inboxId, $command->repliesToMessageId->get()]);
        $this->assertEquals(CreateMessageData::new(self::BODY), $command->data);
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

    /**
     * @param  array<string, mixed>  $values
     */
    #[TestWith([['wallId' => ['w1'], 'colour' => 'blue']])]
    #[TestWith([['wallId' => 'w1', 'colour' => 'plaid']])]
    #[TestWith([['wallId' => 'w1', 'colour' => ['blue']]])]
    public function test_a_value_of_another_type_than_the_command_takes_is_refused(array $values): void
    {
        $this->assertThrows(
            static fn () => new CommandBuilder()->build(PaintCommand::class, self::inputOf($values)),
            CommandValueUnfit::class,
        );
    }

    /**
     * An input that sent the values, by the names of the command.
     *
     * @param  array<string, mixed>  $values
     * @return CommandInput
     */
    private static function inputOf(array $values): CommandInput
    {
        return new readonly class($values, CreateMessageData::new(self::BODY)) implements CommandInput
        {
            /**
             * @param  array<string, mixed>  $values
             * @param  Data  $data
             */
            public function __construct(private array $values, private Data $data) {}

            #[Override]
            public function valueFor(ReflectedParameter $parameter): mixed
            {
                return $this->values[$parameter->name()] ?? null;
            }

            #[Override]
            public function dataOf(string $class): Data
            {
                return $this->data;
            }
        };
    }
}
