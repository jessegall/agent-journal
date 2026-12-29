<?php

declare(strict_types=1);

namespace Tests\Tasks;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\Exceptions\SettingRefused;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tasks\Http\Settings\ModelLevelsBlock;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ModelLevelsBlock::class)]
final class ModelLevelsBlockTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_only_the_drivers_somebody_signed_in_to_show_their_models_with_the_users_levels(): void
    {
        $this->actor();
        $this->codexAccount('Agents');
        $this->dispatch(new UpdateSettingCommand('models.codex.sol.level', '2'));

        $this->get(route('settings.domains.show', 'tasks'))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('settingsBlock.drivers', 1)
            ->where('settingsBlock.drivers.0.levels.0.from.key', 'models.codex.sol.level')
            ->where('settingsBlock.drivers.0.levels.0.from.value', 2)
            ->where('settingsBlock.drivers.0.levels.0.from.isChanged', true)
            ->where('settingsBlock.drivers.0.levels.0.upTo.key', 'models.codex.sol.reach')
            ->where('settingsBlock.drivers.0.levels.0.upTo.value', 5)
            ->has('settingsBlock.words', 5)
            ->etc());
    }

    #[TestWith(['models.codex.luna.reach', '1'])]
    #[TestWith(['models.codex.luna.level', '3'])]
    public function test_the_hardest_task_is_never_below_the_simplest(string $key, string $refused): void
    {
        $this->actor();
        $this->dispatch(new UpdateSettingCommand('models.codex.luna.level', '2'));
        $this->expectException(SettingRefused::class);

        $this->dispatch(new UpdateSettingCommand($key, $refused));
    }

    public function test_a_level_outside_one_to_five_is_refused(): void
    {
        $this->actor();
        $this->expectException(SettingRefused::class);

        $this->dispatch(new UpdateSettingCommand('models.codex.sol.level', '6'));
    }
}
