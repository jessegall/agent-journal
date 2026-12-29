<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use App\Engine\Records\RecordReference;
use Domain\Artifacts\Http\Support\ArtifactShareSection;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The part of the share dialog of an artifact, on its own.
 */
#[TestSubject(ArtifactShareSection::class)]
final class ArtifactShareSectionTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsArtifacts;

    public function test_without_anything_that_gives_a_public_address_it_adds_nothing(): void
    {
        $this->actingOwner();
        $id = $this->artifactOf($this->agentActor())->id;
        $section = $this->app->make(ArtifactShareSection::class);

        $this->assertTrue($section->sectionFor(new RecordReference('artifact', $id))->isEmpty());
        $this->assertTrue($section->pageOf(new RecordReference('artifact', $id), 1)->isEmpty());
    }
}
