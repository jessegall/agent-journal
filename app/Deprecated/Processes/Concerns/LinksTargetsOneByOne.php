<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Concerns;

use App\Deprecated\Notifications\Contracts\NotificationTargetQuery;
use App\Deprecated\Notifications\Dtos\NotificationLink;
use App\Deprecated\Support\IdList;
use PhpOption\Option;

/**
 * A notification target whose page holds few of its targets, so each target's link is read on its own.
 *
 * @phpstan-require-implements NotificationTargetQuery
 *
 * @deprecated
 */
trait LinksTargetsOneByOne
{
    /**
     * @param  string|list<string>  ...$ids
     * @return array<int|string, NotificationLink>
     */
    public function linksFor(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $links = [];

        foreach ($flatIds as $targetId) {
            $this->linkFor($targetId)->forAll(function (NotificationLink $link) use (&$links, $targetId): void {
                $links[$targetId] = $link;
            });
        }

        return $links;
    }

    /**
     * @return Option<NotificationLink>
     */
    abstract private function linkFor(string $targetId): Option;
}
