<?php

declare(strict_types=1);

namespace Tests\Install;

use Symfony\Component\Yaml\Yaml;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\EngineTestCase;

/**
 * An install downloads the images of others and builds its own: one of its own on no server is never asked for.
 */
#[WalkerTest]
final class OwnImagesAreNeverDownloadedTest extends EngineTestCase
{
    /**
     * The start of the name of each image the journal builds itself.
     */
    private const string OWN_IMAGE = '${COMPOSE_PROJECT_NAME}-';

    public function test_a_service_that_only_shares_an_image_of_the_journal_never_downloads_it(): void
    {
        $services = Yaml::parseFile(base_path('compose.yaml'), Yaml::PARSE_CUSTOM_TAGS)['services'];
        $sharing = array_filter($services, $this->sharesOwnImage(...));
        $downloading = array_filter(
            $sharing,
            static fn (array $service): bool => ($service['pull_policy'] ?? 'missing') !== 'never',
        );

        $this->assertArrayHasKey('demos', $sharing);
        $this->assertSame([], array_keys($downloading));
    }

    /**
     * Whether the service runs an image of the journal that another service builds.
     *
     * @param  array<string, mixed>  $service
     */
    private function sharesOwnImage(array $service): bool
    {
        return str_starts_with($service['image'] ?? '', self::OWN_IMAGE) && ! isset($service['build']);
    }
}
