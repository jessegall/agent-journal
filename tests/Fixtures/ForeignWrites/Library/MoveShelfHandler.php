<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignWrites\Library;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Tests\Fixtures\ForeignWrites\Letters\LettersApi;
use Tests\Fixtures\ForeignWrites\Readers\ReadersApi;

#[Handles(MoveShelfCommand::class)]
final readonly class MoveShelfHandler extends CommandHandler
{
    public function __construct(private ReadersApi $readers, private LettersApi $letters) {}

    public function handle(MoveShelfCommand $command): void
    {
        $this->readers->update($command->shelfId);
    }
}
