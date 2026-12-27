<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests;

use App\Engine\Sessions\Dto\SourceImage;
use Carbon\CarbonImmutable;
use Domain\Toolkits\Dto\BuildWork;
use Domain\Toolkits\Images\InstallStepRenderer;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InstallStepRenderer::class)]
final class InstallStepRendererTest extends EngineTestCase
{
    public function test_the_steps_of_an_agent_image_count_by_key_not_by_their_order(): void
    {
        $provider = SourceImage::held('provider', '/', 'sha256:0');
        $search = SourceImage::held('aaa', '/opt/programs/a', 'sha256:1');
        $python = SourceImage::held('bbb', '/opt/programs/b', 'sha256:2');
        $renderer = $this->app->make(InstallStepRenderer::class);

        $key = $renderer->assembly('image', $provider, [$search, $python], $this->work())->key;

        $this->assertSame($key, $renderer->assembly('image', $provider, [$python, $search], $this->work())->key);
        $this->assertNotSame($key, $renderer->assembly('image', $provider, [$search], $this->work())->key);
    }

    /**
     * The work of an attempt whose image offers no program of its own.
     */
    private function work(): BuildWork
    {
        return BuildWork::builder()
            ->buildId((string) Str::ulid())
            ->number(1)
            ->secret('secret')
            ->release('release')
            ->provider('claude')
            ->platform('linux/arm64')
            ->steps([])
            ->lineSteps([])
            ->exports([])
            ->programs([])
            ->baseCommands([])
            ->deadline(CarbonImmutable::now()->addMinute())
            ->build();
    }
}
