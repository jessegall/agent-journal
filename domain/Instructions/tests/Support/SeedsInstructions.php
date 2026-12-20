<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Support;

use App\Engine\Instructions\InstructionComposer;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Commands\UpdateUserInstruction\UpdateUserInstructionCommand;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Instructions\Data\UpdateUserInstructionData;
use Domain\Instructions\Resources\UserInstructionResource;

/**
 * Seeds the pieces of instructions a test needs.
 */
trait SeedsInstructions
{
    /**
     * The name.
     */
    private const string NAME = 'Tone';

    /**
     * The body.
     */
    private const string BODY = 'Answer in short sentences.';

    /**
     * A piece of instructions written by a new user.
     */
    private function instruction(string $body = self::BODY): UserInstructionResource
    {
        $this->actor();

        return $this->dispatch(new CreateUserInstructionCommand(CreateUserInstructionData::new(self::NAME, $body)));
    }

    /**
     * The instructions a new actor gets.
     */
    private function composedText(): string
    {
        return $this->app->make(InstructionComposer::class)->textFor($this->newActor());
    }

    /**
     * Writes the text an hour later, so it is a version of its own.
     */
    private function writeLater(UserInstructionResource $instruction, string $body): UserInstructionResource
    {
        $this->travel(1)->hours();

        return $this->dispatch(
            new UpdateUserInstructionCommand($instruction->id, UpdateUserInstructionData::new(body: $body)),
        );
    }
}
