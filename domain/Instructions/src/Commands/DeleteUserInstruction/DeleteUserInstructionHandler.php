<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\DeleteUserInstruction;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Publishing\Commands\CreateRemovedText\CreateRemovedTextCommand;
use App\Engine\Publishing\Data\CreateRemovedTextData;
use Domain\Instructions\Models\UserInstruction;
use Generator;

#[Handles(DeleteUserInstructionCommand::class)]
final readonly class DeleteUserInstructionHandler extends CommandHandler
{
    /**
     * Deletes a piece of instructions and keeps who removed it.
     *
     * @param  UserInstruction  $instruction
     * @return Generator<int, AtomicCommandBatch, mixed, void>
     */
    public function handle(UserInstruction $instruction): Generator
    {
        $data = CreateRemovedTextData::from(['key' => $instruction->instructionKey()]);

        $instruction->delete();

        yield $this->atomic(self::removalOf($data));
    }

    /**
     * Keeps who removed the text in this command's own transaction, so the publishing after it finds that.
     *
     * @param  CreateRemovedTextData  $data
     * @return Generator<int, CreateRemovedTextCommand, mixed, void>
     */
    private static function removalOf(CreateRemovedTextData $data): Generator
    {
        yield new CreateRemovedTextCommand($data);
    }
}
