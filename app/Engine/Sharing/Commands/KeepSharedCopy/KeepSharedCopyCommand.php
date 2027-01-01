<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Commands\KeepSharedCopy;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Sharing\Dto\ReviewedPage;

/**
 * Keeps the page a person is reviewing, in place of the one they reviewed before.
 *
 * @extends Command<list<string>>
 */
final readonly class KeepSharedCopyCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public ReviewedPage $page) {}
}
