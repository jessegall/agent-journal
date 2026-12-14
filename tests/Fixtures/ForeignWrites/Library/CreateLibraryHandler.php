<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignWrites\Library;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Tests\Fixtures\ForeignWrites\Letters\LettersApi;
use Tests\Fixtures\ForeignWrites\Readers\ReadersApi;

#[Handles(CreateLibraryCommand::class)]
final readonly class CreateLibraryHandler extends CommandHandler
{
    public function __construct(private ReadersApi $readers, private LettersApi $letters) {}

    public function handle(CreateLibraryCommand $command): void
    {
        $this->readers->create($command->shelfId);

        $this->letters->create($command->shelfId);
    }
}
