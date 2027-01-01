<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use App\Authorization\Authorize;
use App\Engine\Actors\Contracts\Actor;
use Domain\Artifacts\Models\Artifact;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Asserts what each of a list of actors may do with an artifact.
 */
trait AssertsArtifactRights
{
    /**
     * Asserts that each actor may read, change and delete the artifact exactly as its row says.
     *
     * @param  string  $artifactId
     * @param  array<string, array{Actor, bool, bool, bool}>  $rows  by what the actor is: the actor, then whether it
     *                                                               reads, changes and deletes
     */
    private function assertRights(string $artifactId, array $rows): void
    {
        $artifact = Artifact::query()->findOrFail($artifactId);
        $expected = [];
        $found = [];

        foreach ($rows as $who => [$actor, $reads, $changes, $deletes]) {
            $gate = $this->app->make(Gate::class)->forUser($actor);

            $expected[$who] = [$reads, $changes, $deletes];

            $found[$who] = [
                $gate->allows(Authorize::Read, $artifact),
                $gate->allows(Authorize::Update, $artifact),
                $gate->allows(Authorize::Delete, $artifact),
            ];
        }

        $this->assertSame($expected, $found);
    }
}
