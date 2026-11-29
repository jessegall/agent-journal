<?php

declare(strict_types=1);

namespace App\Http\Pages\Integrations;

use App\Connections\Data\IntegrationAccountData;
use App\Connections\Data\IntegrationAttemptData;
use App\Connections\Data\IntegrationCatalogueData;
use App\Connections\Data\IntegrationConnectPartData;
use App\Connections\Data\IntegrationServiceData;
use App\Connections\Integrations\Enums\IntegrationAccountAction;
use App\Connections\Integrations\Enums\IntegrationAccountStatus;
use App\Settings\Enums\ActionMethod;
use App\Support\Layout\DeclaredLayoutData;
use App\Support\Layout\DetailPage;
use App\Support\Layout\EmptyListState;
use App\Support\Layout\LayoutActionData;
use App\Support\Layout\LayoutBackData;
use App\Support\Layout\LayoutFormData;
use App\Support\Layout\LayoutNativeData;
use App\Support\Layout\LayoutPartData;
use App\Support\Layout\LayoutRowData;
use App\Support\Layout\ListPage;
use App\Support\Layout\SettingsGroup;
use App\Support\Layout\SettingsRow;

/**
 * The Integrations page as the design draws it: each service by its mark, name and as whom it is connected, and the
 * reader of the chosen one with what it lets the journal do, each of the owner's accounts there with the actions the
 * server allows, and Connect, the one part with no declared form (Home v6 steps 36 and 37).
 */
final readonly class IntegrationsIndex
{
    private const array STATUS_WORDS = [
        'active' => 'Connected',
        'reconnect-required' => 'Needs connecting again',
        'disconnecting' => 'Disconnected here; the service is still being told',
        'disconnected' => 'Disconnected',
    ];

    private const array ATTEMPT_WORDS = [
        'reserved' => 'Opening the service…',
        'awaiting-registration' => 'Waiting for an administrator to register the journal at the service.',
        'awaiting-consent' => 'Waiting for the service…',
        'exchanging' => 'Connecting…',
        'awaiting-confirmation' => 'Confirm the account to finish connecting.',
    ];

    /**
     * @param  string  $chosen  the key of the service to read, or '' for the first
     */
    public function of(IntegrationCatalogueData $catalogue, string $chosen): DeclaredLayoutData
    {
        $chosenKey = $chosen === '' && $catalogue->services !== [] ? $catalogue->services[0]->key : $chosen;
        $connected = array_filter(
            $catalogue->accounts->rows,
            fn (IntegrationAccountData $account) => $account->status === IntegrationAccountStatus::Active,
        );

        return ListPage::build()
            ->title('Integrations')
            ->rows($catalogue->services, fn (IntegrationServiceData $service) => $this->rowOf($service, $catalogue, $chosenKey))
            ->empty(
                EmptyListState::build()
                    ->title('No integrations installed')
                    ->detail('An integration module adds a service the journal can connect to.')
                    ->icon('connections')
                    ->actions([])
                    ->fillsPage(true)
                    ->finish(),
            )
            ->counting(count($connected))
            ->withReader(
                LayoutBackData::build()->href(route('connections.integrations', [], false))->label('Integrations')->finish(),
                ...$this->readerOf($catalogue, $chosenKey),
            )
            ->finish();
    }

    private function rowOf(IntegrationServiceData $service, IntegrationCatalogueData $catalogue, string $chosenKey): LayoutRowData
    {
        $connected = $this->connectedAccountOf($service, $catalogue);
        $row = LayoutRowData::build()
            ->key($service->key)
            ->label($service->label)
            ->detail($connected === null ? ($service->abilities[0] ?? $service->defaultBase) : "Connected as {$connected->label}")
            ->query(['service' => $service->key])
            ->isCurrent($service->key === $chosenKey)
            ->leading([$this->markOf($service, 'service')]);

        if ($connected !== null) {
            $row = $row->trailing([
                LayoutPartData::build()->asBadge()->key('state')->text('Connected')->tone('good')->finish(),
            ]);
        }

        return $row->finish();
    }

    /**
     * @return list<LayoutPartData>
     */
    private function readerOf(IntegrationCatalogueData $catalogue, string $chosenKey): array
    {
        $matches = array_values(array_filter(
            $catalogue->services,
            fn (IntegrationServiceData $service) => $service->key === $chosenKey,
        ));

        if ($matches === []) {
            return [];
        }

        $service = $matches[0];
        $accounts = $this->accountsOf($service, $catalogue);
        $connected = $this->connectedAccountOf($service, $catalogue);
        $standing = [$this->abilitiesOf($service)];

        foreach ($accounts as $account) {
            $standing[] = $this->accountGroup($account)->part();
        }

        foreach ($catalogue->attempts as $attempt) {
            if ($attempt->provider === $service->key) {
                $standing[] = $this->attemptLine($attempt);
            }
        }

        if ($connected === null) {
            $standing[] = $service->isCallbackReady ? $this->connectPart($service, $accounts) : $this->noTunnel($service);
        }

        return [DetailPage::build()->title($service->label)->finish()
            ->above($this->markOf($service, 'service-large'))
            ->summarising($connected === null ? 'Not connected' : "Connected as {$connected->label} on {$connected->instance}")
            ->withStanding(...$standing)
            ->part()];
    }

    private function abilitiesOf(IntegrationServiceData $service): LayoutPartData
    {
        $bullets = array_map(
            fn (string $ability, int $index) => LayoutPartData::build()
                ->asText()
                ->key("ability-{$index}")
                ->value($ability)
                ->style('bullet')
                ->finish(),
            $service->abilities,
            array_keys($service->abilities),
        );

        return LayoutPartData::build()
            ->asBox()
            ->key('abilities')
            ->style('bullets')
            ->children(
                LayoutPartData::build()->asText()->key('abilities-title')->value('It lets the journal')->style('muted')->finish(),
                ...$bullets,
            )
            ->finish();
    }

    /**
     * One of the owner's accounts at the service: as whom, at which instance, where it stands, and the declared actions
     * the server allows now; Connect again goes through the Connect part, since it leaves for the service.
     */
    private function accountGroup(IntegrationAccountData $account): SettingsGroup
    {
        $rows = [
            SettingsRow::build()->key('instance')->label('Instance')->value($account->instance)->finish(),
            SettingsRow::build()
                ->key('status')
                ->label('Status')
                ->help($account->reason === '' ? null : $account->reason)
                ->control(
                    LayoutPartData::build()
                        ->asBadge()
                        ->key('status')
                        ->text(self::STATUS_WORDS[$account->status->value])
                        ->tone($account->status === IntegrationAccountStatus::Active ? 'good' : 'quiet')
                        ->finish(),
                )
                ->finish(),
        ];

        if (in_array(IntegrationAccountAction::Disconnect, $account->actions, true)) {
            $rows[] = SettingsRow::build()
                ->key('disconnect')
                ->label('Disconnect')
                ->help('New uses stop at once; the service is told afterwards.')
                ->control($this->disconnectForm($account))
                ->finish();
        }

        if (in_array(IntegrationAccountAction::RetryCleanup, $account->actions, true)) {
            $rows[] = SettingsRow::build()
                ->key('retry-cleanup')
                ->label('Cleanup at the service')
                ->help('The service has not confirmed the disconnect yet.')
                ->control($this->retryForm($account))
                ->finish();
        }

        return SettingsGroup::build()
            ->key("account-{$account->id}")
            ->title("Connected as {$account->label}")
            ->finish()
            ->withRows(...$rows);
    }

    private function disconnectForm(IntegrationAccountData $account): LayoutPartData
    {
        return $this->actionForm(
            'disconnect',
            LayoutFormData::build()
                ->method(ActionMethod::Delete)
                ->href(route('connections.integrations.disconnect', ['account' => $account->id], false))
                ->fixed(['generation' => (string) $account->generation])
                ->confirmation("Disconnect {$account->label}? New uses stop at once.")
                ->finish(),
            'Disconnect',
        );
    }

    private function retryForm(IntegrationAccountData $account): LayoutPartData
    {
        return $this->actionForm(
            'retry-cleanup',
            LayoutFormData::build()
                ->method(ActionMethod::Post)
                ->href(route('connections.integrations.retry', ['account' => $account->id], false))
                ->isKeyed(true)
                ->finish(),
            'Try the cleanup again',
        );
    }

    private function actionForm(string $key, LayoutFormData $form, string $label): LayoutPartData
    {
        return LayoutPartData::build()
            ->asForm()
            ->key($key)
            ->form($form)
            ->style('inline')
            ->children(
                LayoutPartData::build()
                    ->asAction()
                    ->key("{$key}-send")
                    ->label($label)
                    ->action(LayoutActionData::build()->submits(true)->finish())
                    ->finish(),
            )
            ->finish();
    }

    /**
     * In place of Connect while the journal has no way back from the service: what is missing, and the way to the tunnel
     * settings, which lead back here (Home v6 step 41).
     */
    private function noTunnel(IntegrationServiceData $service): LayoutPartData
    {
        $settings = route('settings.settings', ['section' => 'tunnel', 'back' => 'integrations'], false);

        return LayoutPartData::build()
            ->asBox()
            ->key('no-tunnel')
            ->style('stack')
            ->children(
                LayoutPartData::build()
                    ->asNotice()
                    ->key('no-tunnel-notice')
                    ->style('warning')
                    ->title('No tunnel is set up')
                    ->detail("After you authorize {$service->label}, it sends you back to this journal at a public https "
                        .'address, and this journal has none yet. Set up a tunnel, and Connect comes back here.')
                    ->finish(),
                LayoutPartData::build()
                    ->asAction()
                    ->key('set-up-tunnel')
                    ->label('Set up the tunnel')
                    ->action(LayoutActionData::build()->href($settings)->finish())
                    ->finish(),
            )
            ->finish();
    }

    private function attemptLine(IntegrationAttemptData $attempt): LayoutPartData
    {
        return LayoutPartData::build()
            ->asText()
            ->key("attempt-{$attempt->id}")
            ->value(self::ATTEMPT_WORDS[$attempt->phase->value] ?? $attempt->reason)
            ->style('muted')
            ->finish();
    }

    /**
     * @param  list<IntegrationAccountData>  $accounts
     */
    private function connectPart(IntegrationServiceData $service, array $accounts): LayoutPartData
    {
        $again = array_values(array_filter(
            $accounts,
            fn (IntegrationAccountData $account) => in_array(IntegrationAccountAction::Reconnect, $account->actions, true),
        ));
        $props = new IntegrationConnectPartData(
            $service,
            $accounts === [] ? '' : $accounts[0]->instance,
            $again === [] ? '' : $again[0]->id,
        );

        return LayoutPartData::build()
            ->asNative()
            ->key('connect')
            ->native(LayoutNativeData::build()->component('connections/IntegrationConnectPart')->props($props)->finish())
            ->finish();
    }

    private function markOf(IntegrationServiceData $service, string $style): LayoutPartData
    {
        return LayoutPartData::build()->asText()->key('mark')->value($service->key)->style($style)->finish();
    }

    /**
     * @return list<IntegrationAccountData>
     */
    private function accountsOf(IntegrationServiceData $service, IntegrationCatalogueData $catalogue): array
    {
        return array_values(array_filter(
            $catalogue->accounts->rows,
            fn (IntegrationAccountData $account) => $account->provider === $service->key,
        ));
    }

    private function connectedAccountOf(IntegrationServiceData $service, IntegrationCatalogueData $catalogue): IntegrationAccountData|null
    {
        foreach ($this->accountsOf($service, $catalogue) as $account) {
            if ($account->status === IntegrationAccountStatus::Active) {
                return $account;
            }
        }

        return null;
    }
}
