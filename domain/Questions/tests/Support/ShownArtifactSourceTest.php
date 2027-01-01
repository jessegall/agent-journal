<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Artifacts\ArtifactsDomain;
use Domain\Artifacts\Tests\Support\PublishesArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Questions\Enums\ShownType;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Support\ShownArtifactSource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShownArtifactSource::class)]
#[RequiresOptionalDomain(ArtifactsDomain::class)]
final class ShownArtifactSourceTest extends EngineTestCase
{
    use SeedsAccounts;
    use PublishesArtifacts;

    public function test_an_artifact_is_shown_only_to_who_may_read_it(): void
    {
        $owner = $this->actor();
        $artifact = $this->publish($owner, $this->artifactOf($owner)->id, 0, [
            $this->index('home'),
            [
                'path' => 'screens/home.html',
                'text' => '<h1>Orders</h1>',
            ],
        ]);
        $source = $this->app->make(ShownArtifactSource::class);

        $this->assertSame(ShownType::Artifact, $source->shownTo($artifact->id, $owner)->get()->type);
        $this->assertTrue($source->shownTo($artifact->id, $this->agentActor())->isEmpty());
        $this->assertSame(
            route('artifacts.show', $artifact->id),
            $source->addressesOf([$artifact->id])[$artifact->id]->get(),
        );
        $this->assertSame(1, $source->shownTo($artifact->id, $owner)->get()->revision->get());
        $this->assertSame(
            route('artifacts.version', [$artifact->id, 2]),
            $source->revisionAddress($artifact->id, 2),
        );
    }

    public function test_an_artifact_without_a_published_version_cannot_be_shown(): void
    {
        $owner = $this->actor();
        $artifact = $this->artifactOf($owner);
        $source = $this->app->make(ShownArtifactSource::class);

        $this->assertThrows(
            fn () => $source->shownTo($artifact->id, $owner),
            fn (QuestionRefused $refused) => $refused->refusal === 'question.not_published',
        );
    }
}
