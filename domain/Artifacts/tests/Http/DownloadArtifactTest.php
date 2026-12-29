<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use Domain\Artifacts\Http\Controllers\DownloadArtifactController;
use Domain\Artifacts\Tests\Support\ShowsScreens;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DownloadArtifactController::class)]
final class DownloadArtifactTest extends EngineTestCase
{
    use SeedsAccounts;
    use ShowsScreens;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');

        $this->actor();
    }

    public function test_it_saves_the_source_of_a_version_as_one_text_file(): void
    {
        [, $id] = $this->publishedScreen();

        $response = $this->get(route('artifacts.download', [$id, 1]))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertDownload('payment-screens-v1.txt');

        $this->assertStringContainsString("==== screens/home.html ====\n<h1>Orders</h1>\n", $response->streamedContent());
    }

    public function test_another_user_gets_nothing(): void
    {
        [, $id] = $this->publishedScreen();

        $this->actor();

        $this->withExceptionHandling()->get(route('artifacts.download', [$id, 1]))->assertNotFound();
    }
}
