<?php

declare(strict_types=1);

namespace App\Projects\Commands\RequestManagedProjectExport;

use App\Bus\Command;

/**
 * An empty project folder the journal manages itself is asked for under a free id made from the name, which it gives
 * back; the updater makes it under the installation and binds it into the agent daemon on its next round. Only
 * importing a repository runs it.
 *
 * @extends Command<string>
 */
final readonly class RequestManagedProjectExportCommand extends Command
{
    public function __construct(public string $name) {}
}
