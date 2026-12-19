<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Enums\Icon;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use App\Http\Support\SingleWayRedirection;

#[EngineTest(SingleWayRedirection::class)]
final class SingleWayRedirectionTest extends EngineTestCase
{
    /**
     * The folder address.
     */
    private const string FOLDER_ADDRESS = '/setup/folder';

    /**
     * The back address.
     */
    private const string BACK_ADDRESS = '/setup/welcome';

    public function test_a_step_with_one_way_on_goes_there_at_once(): void
    {
        $redirection = new SingleWayRedirection([$this->way()], false);

        $this->assertSame(self::FOLDER_ADDRESS, $redirection->address()->get());
    }

    public function test_coming_back_to_a_step_with_one_way_goes_back_further_or_shows_the_step(): void
    {
        $withBack = new SingleWayRedirection([$this->way()], true, None::create(), new Some(self::BACK_ADDRESS));
        $withoutBack = new SingleWayRedirection([$this->way()], true);

        $this->assertSame(SetupActionData::back(self::BACK_ADDRESS)->href->getOrElse(null), $withBack->address()->get());
        $this->assertTrue($withoutBack->address()->isEmpty());
    }

    public function test_a_step_with_two_ways_or_a_button_of_its_own_shows(): void
    {
        $twoWays = new SingleWayRedirection([$this->way(), $this->way()], false);
        $primary = new Some(SetupActionData::from(['label' => 'Create']));
        $withPrimary = new SingleWayRedirection([$this->way()], false, $primary);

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
