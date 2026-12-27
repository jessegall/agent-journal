<?php

declare(strict_types=1);

namespace Tests\Install;

use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The servers that answer the journal's requests are named by their exact release, so two journals of one version never
 * run different ones.
 */
#[TestSubject('.docker/web/Dockerfile')]
final class ServerImageTest extends EngineTestCase
{
    #[TestWith(['.docker/web/Dockerfile', 'caddy'])]
    #[TestWith(['.docker/app/Dockerfile', 'dunglas/frankenphp'])]
    public function test_a_server_is_named_by_its_release_and_its_digest(string $dockerfile, string $image): void
    {
        $name = preg_quote($image, '~');

        $this->assertMatchesRegularExpression(
            "~^FROM {$name}:\\d+\\.\\d+\\.\\d+\\S*@sha256:[0-9a-f]{64}(?: AS \\w+)?$~m",
            file_get_contents(base_path($dockerfile)),
        );
    }
}
