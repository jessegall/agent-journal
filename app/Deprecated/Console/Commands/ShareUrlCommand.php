<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\ConsoleOwner;
use App\Deprecated\Sharing\Support\ShareLinkRevealer;
use Illuminate\Console\Command;

/**
 * The owner's deliberate request for a share's public address: printed on this call alone, and only for an active,
 * unexpired share the owner granted.
 *
 * @deprecated
 */
final class ShareUrlCommand extends Command
{
    protected $signature = 'share:url {share : The id of the share}';

    protected $description = 'Print the public address of an active share';

    public function handle(ConsoleOwner $owner, ShareLinkRevealer $links): int
    {
        return $owner->within(fn (ActorReference $actor): int => $this->printLink($links, $actor));
    }

    private function printLink(ShareLinkRevealer $links, ActorReference $actor): int
    {
        $url = $links->linkFor($actor, (string) $this->argument('share'));

        if ($url->isEmpty()) {
            $this->error('This share has no address now: it is not active, has expired, or was granted by another owner.');

            return self::FAILURE;
        }

        $this->line($url->get());

        return self::SUCCESS;
    }
}
