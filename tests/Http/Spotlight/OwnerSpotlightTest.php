<?php

declare(strict_types=1);

namespace Tests\Http\Spotlight;

use App\Http\Spotlight\Sources\OwnerSpotlight;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OwnerSpotlight::class)]
final class OwnerSpotlightTest extends EngineTestCase
{
    public function test_an_owner_is_offered_to_invite_a_user(): void
    {
        $this->actingOwner();

        [$invite] = $this->app->make(OwnerSpotlight::class)->items();

        $this->assertSame(__('core.spotlight.invite_user'), $invite->item->label);
    }

    public function test_anybody_else_is_offered_neither_an_invite_nor_an_update(): void
    {
        $this->actor();

        $this->assertSame([], $this->app->make(OwnerSpotlight::class)->items());
    }
}
