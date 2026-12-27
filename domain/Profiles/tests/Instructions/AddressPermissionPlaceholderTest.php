<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Instructions;

use Domain\Profiles\Instructions\AddressPermissionPlaceholder;
use Domain\Profiles\Tests\Support\SeedsAddressRequests;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AddressPermissionPlaceholder::class)]
final class AddressPermissionPlaceholderTest extends EngineTestCase
{
    use SeedsAddressRequests;

    public function test_an_agent_reads_whether_it_opens_addresses_itself(): void
    {
        $this->startOnProfile(['canOpenAddresses' => true]);

        $placeholder = $this->domain(AddressPermissionPlaceholder::class);

        $this->assertSame(
            __('profiles.instructions.address_permission.on'),
            $placeholder->valueFor($this->agent)->get(),
        );

        $this->assertSame(
            __('profiles.instructions.address_permission.off'),
            $placeholder->valueFor($this->agentActor())->get(),
        );
    }
}
