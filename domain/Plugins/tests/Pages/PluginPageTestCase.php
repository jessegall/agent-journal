<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Pages;

use Domain\Plugins\Http\Requests\PluginCheckRunRequest;
use Domain\Plugins\Http\Requests\PluginRequest;
use Domain\Plugins\Http\Requests\ProjectPluginRequest;
use Domain\Plugins\Tests\Support\SeedsPluginPages;
use Illuminate\Testing\TestResponse;
use Override;
use Tests\Support\EngineTestCase;

/**
 * A test of a page of the plugins, whose signed-in user owns the journal.
 */
abstract class PluginPageTestCase extends EngineTestCase
{
    use SeedsPluginPages;

    /**
     * The fields of a manifest with one check and two settings.
     */
    protected const array CHECKS = [
        'checks' => [[
            'id' => 'php',
            'paths' => ['app/**'],
        ]],
        'settings' => [
            'level' => [
                'type' => 'choice',
                'choices' => ['low', 'high'],
                'default' => 'low',
            ],
            'strict' => [
                'type' => 'flag',
                'default' => false,
            ],
        ],
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->withExceptionHandling();

        $this->useSignedInOwner();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->forgetImportedReleases();

        parent::tearDown();
    }

    /**
     * {@inheritDoc}
     *
     * The record a visit read stays with that visit, as it does between two requests of the server.
     */
    #[Override]
    public function call(
        $method,
        $uri,
        $parameters = [],
        $cookies = [],
        $files = [],
        $server = [],
        $content = null,
    ): TestResponse {
        foreach ([PluginRequest::class, ProjectPluginRequest::class, PluginCheckRunRequest::class] as $request) {
            $this->app->forgetInstance($request);
        }

        return parent::call(
            $method,
            $uri,
            $parameters,
            $cookies,
            $files,
            $server,
            $content,
        );
    }
}
