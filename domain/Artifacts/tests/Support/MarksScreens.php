<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Artifacts\Models\Artifact;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;

/**
 * Seeds an artifact of an agent with a screen the agent says it still works on.
 */
trait MarksScreens
{
    use PublishesArtifacts;
    use SeedsAccounts;

    /**
     * An agent and the id of its artifact, published with the screen "home" marked.
     *
     * @param  list<string>  $inProgress
     * @return array{Actor, string}
     */
    private function markedArtifact(array $inProgress = ['home']): array
    {
        Storage::fake('artifacts');

        $this->actor();

        $agent = $this->agentActor();
        $id = $this->artifactOf($agent)->id;

        $this->publish($agent, $id, 0, [
            $this->index('home'),
            [
                'path' => 'screens/home.html',
                'text' => '<h1>Orders</h1>',
            ],
        ], inProgress: $inProgress);

        return [$agent, $id];
    }

    /**
     * Whether somebody works on a screen of the artifact.
     */
    private function isWorkedOn(string $artifactId): bool
    {
        return Artifact::query()->findOrFail($artifactId)->worker()->isDefined();
    }
}
