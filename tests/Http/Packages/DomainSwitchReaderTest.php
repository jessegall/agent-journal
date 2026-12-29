<?php

declare(strict_types=1);

namespace Tests\Http\Packages;

use App\Http\Support\DomainSwitchReader;
use Domain\TestExtension\TestExtensionDomain;
use Tests\Engine\Extensions\SeedsExtensions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DomainSwitchReader::class)]
final class DomainSwitchReaderTest extends EngineTestCase
{
    use SeedsExtensions;

    public function test_only_a_package_built_in_by_hand_says_that_its_files_stay(): void
    {
        $this->actingOwner();

        $stays = __('core.pages.settings.domain_switch.package_line');
        $reader = fn (): DomainSwitchReader => $this->app->make(DomainSwitchReader::class);

        $this->assertStringContainsString($stays, $reader()->of(new TestExtensionDomain())->line);

        $this->installsList(
            ['box-labels' => $this->keptVersion('box-labels')],
            domains: ['box-labels' => TestExtensionDomain::class],
        );

        $this->assertStringNotContainsString($stays, $reader()->of(new TestExtensionDomain())->line);
    }
}
