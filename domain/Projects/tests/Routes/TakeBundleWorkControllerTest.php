<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use Domain\Projects\Http\Controllers\TakeBundleWorkController;
use Domain\Projects\Tests\Support\SeedsBundles;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TakeBundleWorkController::class)]
final class TakeBundleWorkControllerTest extends EngineTestCase
{
    use SeedsBundles;

    public function test_the_terminal_sees_the_branch_it_is_to_pack_only_when_it_is_the_source(): void
    {
        $bundle = $this->branchBundle();

        $this->withToken(self::SOURCE_KEY)->getJson('/projects/bundles/work')
            ->assertOk()->assertJsonPath('pack.id', $bundle->id)->assertJsonPath('receive', null);

        $this->withToken(self::READER_KEY)->getJson('/projects/bundles/work')
            ->assertOk()->assertJsonPath('pack', null)->assertJsonPath('receive', null);
    }
}
