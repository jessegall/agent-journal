<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Commands\UpdateAccount\UpdateAccountCommand;
use App\Engine\Drivers\Accounts\Data\UpdateAccountData;
use App\Http\Middleware\ActAsDriverRun;
use App\Http\TerminalMenus\Data\MenuResponseData;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Terminals\Dto\StartSelection;
use Domain\Terminals\Exceptions\StartChoiceRefused;
use Domain\Terminals\Http\Requests\ChooseSettingsMenuRequest;
use Domain\Terminals\Menus\SettingsMenuReader;
use Domain\Terminals\Menus\StartMenuReader;
use Illuminate\Support\Arr;

/**
 * Takes a choice on a running conversation's settings: an item opens its list, and an option of a list is kept for the
 * conversation's agent from its next start on. A screen made from what changed since is refused with 409, and an option
 * that is not offered with 422.
 */
final readonly class ChooseSettingsMenuController
{
    public function __construct(
        private SettingsMenuReader $settings,
        private StartMenuReader $start,
        private AgentsApi $agents,
        private CommandBus $commands,
    ) {}

    /**
     * The item's list, or the settings with the option kept.
     */
    public function __invoke(ChooseSettingsMenuRequest $request): MenuResponseData
    {
        $isMadeFromCurrent = $this->isMadeFromCurrentOptions($request);

        if (! $isMadeFromCurrent) {
            throw StartChoiceRefused::changed();
        }

        $isSettings = $request->screen() === 'settings';

        if ($isSettings) {
            return $this->listOf($request);
        }

        return $this->keptOption($request);
    }

    /**
     * Whether the screen was made from the accounts, models and efforts offered now.
     */
    private function isMadeFromCurrentOptions(ChooseSettingsMenuRequest $request): bool
    {
        $run = ActAsDriverRun::runOf($request);
        $project = $this->settings->projectOf($run->asResource());
        $selection = $request->selection();

        return $this->start->revisionOf($project, $selection) === $request->revision();
    }

    /**
     * The list of the item chosen on the settings.
     */
    private function listOf(ChooseSettingsMenuRequest $request): MenuResponseData
    {
        $run = ActAsDriverRun::runOf($request);
        $project = $this->settings->projectOf($run->asResource());
        $selection = $request->selection();
        $item = $request->button();

        $address = route('terminals.menus.settings-choose', [], false);

        return $this->start->choiceMenuOf($project, $selection, $item, $address)->toMenuResponse();
    }

    /**
     * Keeps the option chosen on a list for the agent, and answers the settings again.
     */
    private function keptOption(ChooseSettingsMenuRequest $request): MenuResponseData
    {
        $run = ActAsDriverRun::runOf($request);
        $project = $this->settings->projectOf($run->asResource());
        $selection = $request->selection();
        $item = $request->item();
        $option = $request->button();
        $isOffered = $this->start->isOffered($project, $selection, $item, $option);

        if (! $isOffered) {
            throw StartChoiceRefused::notOffered($item);
        }

        $chosen = $this->start->chosen($project, $selection, $item, $option);
        $agent = $this->settings->agentOfRun($run->asResource());
        $isDeliveryMethod = $item === 'wake';

        if ($isDeliveryMethod) {
            $this->keepDeliveryMethod($project, $chosen);
        } else {
            $this->keep($agent, $chosen);
        }

        $menu = $this->settings->settingsMenuOf(
            $run->asResource(),
            $run->isTurnOpen(),
            $request->switchKey(),
            $request->canType(),
        );

        return $menu->toMenuResponse();
    }

    /**
     * Gives the agent the chosen account, model and effort: another account switches it, the same one only updates.
     */
    private function keep(AgentContract $agent, StartSelection $chosen): void
    {
        $values = Arr::only($chosen->values(), ['model', 'effort']);

        $newAccount = $chosen->account->filter(self::isAccountSwitch($agent, ?));

        foreach ($newAccount as $accountId) {
            $this->agents->switchAccount($agent->id, $accountId, ...$values);

            return;
        }

        $this->agents->update($agent->id, ...$values);
    }

    /**
     * Whether the chosen account moves the agent to another account than its own, which the local account never does.
     */
    private static function isAccountSwitch(AgentContract $agent, string $accountId): bool
    {
        return $accountId !== $agent->accountId && $accountId !== 'local';
    }

    /**
     * Keeps the chosen way to reach the program on the owner's local account of it.
     */
    private function keepDeliveryMethod(ProjectContract $project, StartSelection $chosen): void
    {
        $local = $this->settings->localAccountOf($project, $chosen);
        $deliveryMethod = $this->start->deliveryMethodFor($project, $chosen);
        $data = UpdateAccountData::fromDeliveryMethod($deliveryMethod);

        $this->commands->dispatch(new UpdateAccountCommand($local->id, $data));
    }
}
