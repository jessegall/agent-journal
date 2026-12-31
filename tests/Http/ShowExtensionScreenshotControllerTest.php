<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Extensions\Commands\KeepExtensionVersion\KeepExtensionVersionCommand;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Data\ExtensionScreenshotData;
use App\Engine\Extensions\Dto\CreateExtensionData;
use App\Engine\Extensions\Dto\CreateExtensionVersionData;
use App\Engine\Extensions\ExtensionFiles;
use App\Engine\Extensions\Resources\ExtensionVersionResource;
use App\Http\Controllers\Settings\ShowExtensionScreenshotController;
use Tests\Engine\Extensions\DrawsScreenshots;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowExtensionScreenshotController::class)]
final class ShowExtensionScreenshotControllerTest extends EngineTestCase
{
    use DrawsScreenshots;

    public function test_it_gives_the_file_as_the_picture_it_is_and_nothing_that_runs(): void
    {
        $this->actingOwner();

        $version = $this->versionWithPicture();

        $response = $this->get($this->addressOf($version, 'one.png'))->assertOk();

        $this->assertSame($this->png(10, 10), $response->getContent());
        $response->assertHeader('Content-Type', 'image/png');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('sandbox', (string) $response->headers->get('Content-Security-Policy'));
    }

    public function test_a_file_that_is_no_screenshot_of_the_version_is_no_page(): void
    {
        $this->actingOwner();
        $version = $this->versionWithPicture();
        $this->withExceptionHandling();

        $this->get($this->addressOf($version, 'hidden.svg'))->assertNotFound();
    }

    public function test_one_who_is_not_signed_in_gets_nothing(): void
    {
        $version = $this->versionWithPicture();
        $this->withExceptionHandling();

        $this->get($this->addressOf($version, 'one.png'))->assertRedirect();
    }

    public function test_one_that_is_not_an_owner_gets_nothing(): void
    {
        $version = $this->versionWithPicture();
        $this->actor();
        $this->withExceptionHandling();

        $this->get($this->addressOf($version, 'one.png'))->assertNotFound();
    }

    private function addressOf(ExtensionVersionResource $version, string $name): string
    {
        return route('settings.extensions.screenshot', ['version' => $version->id, 'screenshot' => $name]);
    }

    private function versionWithPicture(): ExtensionVersionResource
    {
        $files = [
            'screenshots/one.png' => $this->png(10, 10),
            'screenshots/hidden.svg' => '<svg/>',
        ];
        $facts = ExtensionFacts::from(['screenshots' => [new ExtensionScreenshotData('one.png', 'image/png', 10, 10)]]);

        return $this->dispatch(new KeepExtensionVersionCommand(
            new CreateExtensionData(
                'acme/recipes',
                'recipes',
                'https://github.com/acme/recipes',
                '01hzzzzzzzzzzzzzzzzzzzzzzz',
            ),
            new CreateExtensionVersionData(
                commit: str_repeat('a', 40),
                version: '1.0.0',
                digest: 'first',
                files: ExtensionFiles::pack($files),
                facts: $facts,
                refusals: [],
            ),
        ));
    }
}
