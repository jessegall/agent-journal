<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Enums\Icon;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use App\Http\Pages\Setups\SingleWayRedirection;
use PhpOption\None;
use PhpOption\Some;

#[EngineTest(SingleWayRedirection::class)]
final class SingleWayRedirectionTest extends EngineTestCase
{
    private const string FOLDER_ADDRESS = '/setup/folder';

    private const string BACK_ADDRESS = '/setup/welcome';

    public function test_a_step_with_one_way_on_goes_there_at_once(): void
    {
        $redirection = new SingleWayRedirection([$this->way()], None::create(), None::create(), false);

        $this->assertSame(self::FOLDER_ADDRESS, $redirection->address()->get());
    }

    public function test_coming_back_to_a_step_with_one_way_goes_back_further_or_shows_the_step(): void
    {
        $withBack = new SingleWayRedirection([$this->way()], None::create(), new Some(self::BACK_ADDRESS), true);
        $withoutBack = new SingleWayRedirection([$this->way()], None::create(), None::create(), true);

        $this->assertSame(SetupActionData::back(self::BACK_ADDRESS)->href, $withBack->address()->get());
        $this->assertTrue($withoutBack->address()->isEmpty());
    }

    public function test_a_step_with_two_ways_or_a_button_of_its_own_shows(): void
    {
        $twoWays = new SingleWayRedirection([$this->way(), $this->way()], None::create(), None::create(), false);
        $primary = new Some(SetupActionData::from(['label' => 'Create']));
        $withPrimary = new SingleWayRedirection([$this->way()], $primary, None::create(), false);

        $this->assertTrue($twoWays->address()->isEmpty());
        $this->assertTrue($withPrimary->address()->isEmpty());
    }

    /**
     * A card that leads to the folder step.
     */
    private function way(): SetupOptionData
    {
        return SetupOptionData::linkTo(self::FOLDER_ADDRESS, 'folder', Icon::Project, 'Folder', 'A folder');
    }
}
