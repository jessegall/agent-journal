<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Commands\AskToPlay\AskToPlayCommand;
use Domain\Artifacts\Dto\PlayAsk;
use Domain\Artifacts\Models\Artifact;

/**
 * Publishes a design of a user's agent and asks to play it, as that user.
 */
trait PlaysArtifacts
{
    use PublishesArtifacts;

    private const string JOURNAL = 'http://localhost';

    private const string DOOR = 'http://127.0.0.1:54710';

    /**
     * The signed-in user and the id of a design with two screens.
     *
     * @param  string  $title
     * @param  Option<Actor>  $user  the signed-in user, or none to sign in a new one
     * @return array{Actor, string}
     */
    private function playableDesign(string $title = 'Payment screens', Option $user = new None()): array
    {
        $person = $user->getOrCall($this->actor(...));
        $agent = $this->agentActor();
        $id = $this->artifactOf($agent, $title)->id;

        $this->publish($agent, $id, 0, [
            $this->index('home', 'done'),
            [
                'path' => 'screens/home.html',
                'text' => '<button data-screen="done">Pay</button>',
            ],
            [
                'path' => 'screens/done.html',
                'text' => '<h1>Paid</h1>',
            ],
        ]);

        return [$person, $id];
    }

    /**
     * @param  Actor  $actor
     * @param  string  $artifactId
     * @return PlayAsk
     */
    private function askToPlay(Actor $actor, string $artifactId): PlayAsk
    {
        return $this->asActor($actor, fn (): PlayAsk => $this->dispatch(
            new AskToPlayCommand($artifactId, Artifact::query()->findOrFail($artifactId)->version, self::JOURNAL, self::DOOR),
        ));
    }

    /**
     * The one-time code of the door's page for a design whose playing file is made.
     */
    private function pageTicket(Actor $user, string $artifactId): string
    {
        $this->askToPlay($user, $artifactId);

        return $this->askToPlay($user, $artifactId)->ticket->get();
    }
}
