<?php

declare(strict_types=1);

namespace Domain\Screenshots\Commands\RequestBrowser;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Screenshots\Jobs\DockBrowserInstall;
use Domain\Screenshots\Models\BrowserInstall;
use Generator;

#[Handles(RequestBrowserCommand::class)]
final readonly class RequestBrowserHandler extends CommandHandler
{
    /**
     * Keeps that the chat asked, and docks its card there.
     *
     * @param  Inbox  $inbox
     * @param  Actor  $actor
     * @return Generator<mixed, DockBrowserInstall, mixed, BrowserInstall>
     */
    public function handle(Inbox $inbox, Actor $actor): Generator
    {
        $install = BrowserInstall::create($actor, $inbox->id);

        yield new DockBrowserInstall($install->id);

        return $install;
    }
}
