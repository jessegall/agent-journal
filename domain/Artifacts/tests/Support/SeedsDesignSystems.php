<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Artifacts\Models\ArtifactSystemChoice;
use Domain\Artifacts\Support\DesignSystemImport;
use Domain\Artifacts\System\SystemZip;

/**
 * Brings the made-up design system in as a person does, and reads what was chosen.
 */
trait SeedsDesignSystems
{
    use MakesSystemZips;
    use PublishesArtifacts;

    /**
     * The id of a design system the person brought in, with the files given in place of the made-up ones.
     *
     * @param  Actor  $person
     * @param  array<string, string>  $files
     * @return string
     */
    private function systemOf(Actor $person, array $files = []): string
    {
        if ($this->containers === []) {
            $this->fakeStillContainer();
        }

        return $this->asActor($person, function () use ($files): string {
            $intake = $this->app->make(SystemZip::class)->read($this->zipOf([...$this->systemFiles(), ...$files]));

            return $this->app->make(DesignSystemImport::class)->import($intake, 'Spoke')->id;
        });
    }

    /**
     * Gives the design system a next version with other rules.
     */
    private function publishNewRules(Actor $person, string $systemId, int $basedOn): void
    {
        $this->publish($person, $systemId, $basedOn, [
            [
                'path' => 'README.md',
                'text' => "- Version {$basedOn} and one more.",
            ],
        ]);
    }

    /**
     * What is chosen for the scope.
     */
    private function choiceOf(string $scope): ArtifactSystemChoice|null
    {
        return ArtifactSystemChoice::query()->inScope($scope)->first();
    }
}
