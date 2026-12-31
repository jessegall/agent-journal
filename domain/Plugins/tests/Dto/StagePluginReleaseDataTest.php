<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Enums\PluginSourceType;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StagePluginReleaseData::class)]
final class StagePluginReleaseDataTest extends EngineTestCase
{
    #[TestWith(['git:https://example.com/acme/box.git', true])]
    #[TestWith(['git:https://example.com/acme/box/', true])]
    #[TestWith(['git:https://example.com/acme/boxes', false])]
    #[TestWith(['folder:https://example.com/acme/box', false])]
    public function test_an_address_is_the_same_with_and_without_git_behind_it(string $origin, bool $isSame): void
    {
        $source = new StagePluginReleaseData(
            PluginSourceType::Git,
            'https://example.com/acme/box',
            new Some('v1.0.0'),
            new None(),
        );

        $this->assertSame($isSame, $source->isAt($origin));
    }
}
