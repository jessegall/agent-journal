<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\OpenInbox;

use App\Support\ActorReference;
use App\Support\Command;

/**
 * Opens the inbox of exactly these members, or finds the one they already have; returns its id. A title is only what a
 * new inbox is shown as: it never makes a second inbox and never renames one.
 *
 * @extends Command<string>
 */
final readonly class OpenInboxCommand extends Command
{
    /**
     * @param  list<ActorReference>  $members
     */
    public function __construct(public array $members, public string|null $title = null) {}
}
