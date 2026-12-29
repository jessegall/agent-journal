<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\SetupClashReader;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SetupClashReader::class)]
final class SetupClashReaderTest extends EngineTestCase
{
    use SeedsExtensions;

    public function test_a_setup_with_the_key_of_its_extension_clashes_with_nothing(): void
    {
        $this->installsExampleAs('test-extension');

        $this->assertSame([], $this->app->make(SetupClashReader::class)->lines());
    }

    public function test_an_installed_extension_whose_setup_has_another_key_is_named(): void
    {
        $this->installsExampleAs('box-labels');

        $lines = $this->app->make(SetupClashReader::class)->lines();

        $this->assertCount(1, $lines);
        $this->assertStringContainsString('box-labels', $lines[0]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }

    /**
     * @return void
     */
    private function installsExampleAs(string $key): void
    {
        $version = $this->keptVersion($key);

        $this->installsList([$key => $version], domains: [$key => TestExtensionDomain::class]);
    }
}
