<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\InstallInboxes;

use App\Bus\Attributes\RunContext;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Inboxes\BuiltInInboxCatalogue;

#[RunContext(CommandEntry::HostControl, 'inbox install')]
final readonly class InstallInboxesHandler implements CommandHandler
{
    public function __construct(private BuiltInInboxCatalogue $inboxes) {}

    public function handle(InstallInboxesCommand $command): void
    {
        $this->inboxes->install();
    }
}
