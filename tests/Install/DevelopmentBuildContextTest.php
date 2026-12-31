<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Symfony\Component\Yaml\Yaml;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Holds every image a development update builds to the checkout of its commit.
 */
#[TestSubject('compose.override.yaml')]
final class DevelopmentBuildContextTest extends EngineTestCase
{
    public function test_every_image_an_update_builds_comes_from_the_checkout_of_the_commit(): void
    {
        $script = File::get(base_path('scripts/lib/development-release.sh'));
        $override = Yaml::parseFile(base_path('compose.override.yaml'), Yaml::PARSE_CUSTOM_TAGS);

        $this->assertSame(1, preg_match('~^has_built_image\(\) \{ case \$1 in ([a-z|-]+)\)~m', $script, $built));

        foreach (explode('|', $built[1]) as $service) {
            $this->assertSame(
                '${JOURNAL_SOURCE_FOLDER:-.}',
                $override['services'][$service]['build']['context'] ?? null,
                $service,
            );
        }
    }
}
