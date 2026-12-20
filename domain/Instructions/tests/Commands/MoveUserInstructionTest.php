<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Instructions\Commands\MoveUserInstruction\MoveUserInstructionCommand;
use Domain\Instructions\Events\UserInstructionMoved;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Illuminate\Support\Str;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(MoveUserInstructionCommand::class)]
final class MoveUserInstructionTest extends EngineTestCase
{
    use SeedsInstructions;

    public function test_agents_read_the_instructions_in_the_order_they_are_put_in(): void
    {
        $this->instruction('First text.');

        $second = $this->instruction('Second text.');
        $third = $this->instruction('Third text.');

        $this->assertSame(['First', 'Second', 'Third'], $this->readingOrder());
        $this->recordEvents();
        $this->dispatch(new MoveUserInstructionCommand($third->id));

        $this->assertRaised(UserInstructionMoved::class);
        $this->assertSame(['Third', 'First', 'Second'], $this->readingOrder());

        $this->dispatch(new MoveUserInstructionCommand($second->id, new Some($third->id)));
        $this->assertSame(['Third', 'Second', 'First'], $this->readingOrder());
        $this->dispatch(new MoveUserInstructionCommand($third->id, new Some($second->id)));
        $this->assertSame(['Second', 'Third', 'First'], $this->readingOrder());
    }

    /**
     * The first words of the three texts, in the order an agent reads them.
     *
     * @return list<string>
     */
    private function readingOrder(): array
    {
        return Str::matchAll('/(First|Second|Third) text/', $this->composedText())->all();
    }
}
