<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Commands\UpdateAccount\UpdateAccountCommand;
use App\Engine\Drivers\Accounts\Data\UpdateAccountData;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Middleware\ActAsDriverRun;
use App\Http\TerminalMenus\Data\MenuResponseData;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Terminals\Dto\StartSelection;
use Domain\Terminals\Enums\StartItem;
use Domain\Terminals\Exceptions\StartChoiceRefused;
use Domain\Terminals\Http\Requests\ChooseSettingsMenuRequest;
use Domain\Terminals\Menus\SettingsMenuReader;
use Domain\Terminals\Menus\StartMenuReader;
use Domain\Terminals\Menus\StartOptions;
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
        $run = ActAsDriverRun::runOf($request);
        $project = $this->settings->projectOf($run->asResource());
        $options = $this->start->optionsFor($project, $request->selection());

        if ($options->revision() !== $request->revision()) {
            throw StartChoiceRefused::changed();
        }

        if ($request->screen() === 'settings') {
            return $this->listOf($request, $project, $options);
        }

        return $this->keptOption($request, $run, $project, $options);
    }

    /**
     * The list of the item chosen on the settings.
     */
    private function listOf(
        ChooseSettingsMenuRequest $request,
        ProjectContract $project,
        StartOptions $options,
    ): MenuResponseData {
        $address = route('terminals.menus.settings-choose', [], false);

        $item = Option::fromValue(StartItem::tryFrom($request->button()))
            ->getOrThrow(StartChoiceRefused::notOffered('button'));

        return $this->start->choiceMenuOf($project, $options, $item, $address)->toMenuResponse();
    }

    /**
     * Keeps the option chosen on a list for the agent, and answers the settings again.
     */
    private function keptOption(
        ChooseSettingsMenuRequest $request,
        DriverRun $run,
        ProjectContract $project,
        StartOptions $options,
    ): MenuResponseData {
        $item = $request->item()->getOrThrow(StartChoiceRefused::notOffered('values.item'));
        $option = $request->button();

        if (! $options->offers($item, $option)) {
            throw StartChoiceRefused::notOffered("values.{$item->value}");
        }

        $chosen = $this->start->optionsFor($project, $options->given->with([$item->value => $option]));

        if ($item->is(StartItem::Wake)) {
            $this->keepDeliveryMethod($project, $chosen);
        } else {
            $this->keep($this->settings->agentOfRun($run->asResource()), $chosen->chosen);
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
        $values = Arr::only($chosen->values(), [StartItem::Model->value, StartItem::Effort->value]);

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
     * Keeps the chosen way to reach the driver on the owner's local account of it.
     */
    private function keepDeliveryMethod(ProjectContract $project, StartOptions $options): void
    {
        $local = Account::query()->localOf($project->actorId, $options->provider)->firstOrFail();
        $data = UpdateAccountData::fromDeliveryMethod($options->deliveryMethod());

        $this->commands->dispatch(new UpdateAccountCommand($local->id, $data));
    }
}
