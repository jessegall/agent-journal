<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignWrites\Library;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Tests\Fixtures\ForeignWrites\Letters\LettersApi;
use Tests\Fixtures\ForeignWrites\Readers\ReadersApi;

#[Handles(UpdateShelfCommand::class)]
final readonly class UpdateShelfHandler extends CommandHandler
{
    public function __construct(private ReadersApi $readers, private LettersApi $letters) {}

    public function handle(UpdateShelfCommand $command): void
    {
        $this->readers->countOf($command->shelfId);

        $this->readers->update($command->shelfId);

        $this->letters->create($command->shelfId);
    }
}
