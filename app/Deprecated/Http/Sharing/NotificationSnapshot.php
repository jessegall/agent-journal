<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Sharing;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Bus\Dtos\TransactionSetup;
use App\Deprecated\Bus\Transaction;
use App\Deprecated\Http\ReadOnce;
use App\Deprecated\Notifications\Data\NotificationPage;
use App\Deprecated\Notifications\Models\NotificationScope;
use App\Deprecated\Notifications\NotificationScopeKeyFactory;
use App\Deprecated\Notifications\Support\NotificationFeed;
use App\Deprecated\Resolvers\Notifications\RecipientScopeResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The request's one notification head of the effective actor: its scope resolved once, and its count, version, replay
 * cursor and newest receipts read from one repeatable-read snapshot, the finished page kept for the request.
 *
 * @deprecated
 */
#[Scoped]
final class NotificationSnapshot
{
    private readonly ReadOnce $head;

    public function __construct(
        private readonly NotificationFeed $feed,
        private readonly NotificationScopeKeyFactory $scopes,
        private readonly CurrentActor $actors,
        private readonly Transaction $transaction,
    ) {
        $this->head = new ReadOnce($this->readHead(...));
    }

    /**
     * The newest page of the actor's notifications, read at most once a request.
     */
    public function head(): NotificationPage
    {
        return ($this->head)();
    }

    /**
     * Reads the head in a snapshot of its own; inside a transaction already open, such as a command's, it reads there.
     */
    private function readHead(): NotificationPage
    {
        if ($this->transaction->isOpen()) {
            return $this->headOfActor();
        }

        return $this->transaction->run($this->headOfActor(...), TransactionSetup::forReading());
    }

    private function headOfActor(): NotificationPage
    {
        $actor = $this->actors->actor();
        $key = $this->scopes->keyFor($actor);

        return RecipientScopeResolver::of($key, $actor)->resolve()
            ->map(fn (NotificationScope $scope) => $this->feed->pageOf($scope))
            ->getOrCall(NotificationPage::emptyScope(...));
    }
}
