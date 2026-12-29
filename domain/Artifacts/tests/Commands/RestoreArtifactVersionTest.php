<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use Domain\Artifacts\Commands\RestoreArtifactVersion\RestoreArtifactVersionCommand;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Tests\Support\PublishesArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RestoreArtifactVersionCommand::class)]
final class RestoreArtifactVersionTest extends EngineTestCase
{
    use PublishesArtifacts;
    use SeedsAccounts;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
    }

    public function test_an_old_version_comes_back_as_a_new_one_without_another_file(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $id = $this->artifactOf($agent)->id;

        $this->publish($agent, $id, 0, [
            $this->index('home'),
            [
                'path' => 'screens/home.html',
                'text' => 'first',
            ],
        ]);

        $this->publish($agent, $id, 1, [[
            'path' => 'screens/home.html',
            'text' => 'second',
        ]]);

        $this->asActor($agent, fn () => $this->dispatch(new RestoreArtifactVersionCommand($id, 1, 2)));

        $this->assertSame(3, Artifact::query()->findOrFail($id)->version);
        $this->assertSame($this->contentsOf($id, 1), $this->contentsOf($id, 3));
        $this->assertSame(3, $this->filesOnDisk());
        $this->assertCount(2, $this->containers);
    }
}
