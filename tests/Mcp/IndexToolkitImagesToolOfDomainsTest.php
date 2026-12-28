<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Docker\Contracts\DockerService;
use App\Mcp\JournalServer;
use Domain\Profiles\Tests\Support\PicksImages;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Mcp\Tools\IndexToolkitImagesTool;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(IndexToolkitImagesTool::class)]
final class IndexToolkitImagesToolOfDomainsTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use PicksImages;
    use SeedsProfiles;
    use UsesTestCatalogues;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();
        $this->importCatalogue('two-steps');
        $this->observeTarget('claude');
    }

    public function test_the_users_and_the_failed_builds_of_a_page_are_read_at_once(): void
    {
        $this->app->make(DockerService::class)->exitCode = 1;

        $profile = $this->profile();

        $images = [];

        foreach (range(1, 3) as $number) {
            $image = $this->createImage("Demo {$number}", ['demo-kit']);

            $this->buildImage($image);

            $images[] = $image;
        }

        $this->pick($profile, $images[0]);

        $list = fn () => JournalServer::tool(IndexToolkitImagesTool::class);

        $this->assertCount(1, $this->queriesOn('profiles', $list));
        $this->assertCount(1, $this->queriesOn('toolkit_builds', $list));
        $this->assertCount(1, $this->queriesOn('toolkit_attempts', $list));
        $this->assertCount(1, $this->queriesOn('toolkit_probes', $list));

        $list()
            ->assertSee('"total":3')
            ->assertSee('"usedBy":'.json_encode([$profile->name]))
            ->assertSee('"usedBy":[]')
            ->assertSee('"state":"failed"');
    }
}
