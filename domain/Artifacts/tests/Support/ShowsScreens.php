<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Artifacts\Models\ArtifactScreen;

/**
 * Publishes a design with one screen, made by an agent of the signed-in user.
 */
trait ShowsScreens
{
    use PublishesArtifacts;

    /**
     * The agent that made it, the id of the design and its screen.
     *
     * @return array{Actor, string, ArtifactScreen}
     */
    private function publishedScreen(): array
    {
        $agent = $this->agentActor();
        $id = $this->artifactOf($agent, 'Payment screens')->id;

        $this->publish($agent, $id, 0, [
            $this->index('home'),
            [
                'path' => 'screens/home.html',
                'text' => '<h1>Orders</h1>',
            ],
        ]);

        return [$agent, $id, ArtifactScreen::query()->orderByDesc('id')->firstOrFail()];
    }
}
