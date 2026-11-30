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
use App\Http\Components\Action\Enums\ActionStyle;
use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Detail\DetailPage;
use App\Http\Components\Detail\LayoutBackData;
use App\Http\Components\Form\Enums\FormStyle;
use App\Http\Components\Form\LayoutForm;
use App\Http\Components\Form\LayoutFormData;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\List\EmptyListState;
use App\Http\Components\List\ListPage;
use App\Http\Components\Notice\Enums\NoticeStyle;
use App\Http\Components\Notice\LayoutNotice;
use App\Http\Components\Settings\SettingsGroup;
use App\Http\Components\Settings\SettingsRow;
use App\Http\Components\Text\Enums\BadgeTone;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Http\Pages\Integrations\Partials\IntegrationConnectPart;
use App\Http\Pages\Page;
use App\Settings\Enums\ActionMethod;

/**
 * The Integrations page as the design draws it: each service by its mark, name and as whom it is connected, and the
 * reader of the chosen one with what it lets the journal do, each of the owner's accounts there with the actions the
 * server allows, and Connect, the one part with no declared form (Home v6 steps 36 and 37).
 */
final readonly class IntegrationsIndex extends Page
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
    public function of(IntegrationCatalogueData $catalogue, string $chosen): LayoutTree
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
                LayoutBackData::build()
                    ->href(route('connections.integrations', [], false))
                    ->label('Integrations')
                    ->finish(),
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
            ->leading([$this->markOf($service, TextStyle::Service)]);

        if ($connected !== null) {
            $row = $row->trailing([
                LayoutText::build()->asBadge()->key('state')->text('Connected')->tone(BadgeTone::Good)->finish(),
            ]);
        }

        return $row->finish();
    }

    /**
     * @return list<Component>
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
            ->markedBy($this->markOf($service, TextStyle::ServiceLarge))
            ->summarising($connected === null ? 'Not connected' : "Connected as {$connected->label} on {$connected->instance}")
            ->withStanding(...$standing)
            ->part()];
    }

    private function abilitiesOf(IntegrationServiceData $service): Component
    {
        $bullets = array_map(
            fn (string $ability, int $index) => LayoutText::build()
                ->key("ability-{$index}")
                ->text($ability)
                ->style(TextStyle::Bullet)
                ->finish(),
            $service->abilities,
            array_keys($service->abilities),
        );

        return LayoutBox::build()
            ->key('abilities')
            ->style(BoxStyle::Bullets)
            ->children(
                LayoutText::build()
                    ->key('abilities-title')
                    ->text('It lets the journal')
                    ->style(TextStyle::Muted)
                    ->finish(),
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
                    LayoutText::build()
                        ->asBadge()
                        ->key('status')
                        ->text(self::STATUS_WORDS[$account->status->value])
                        ->tone(
                            $account->status === IntegrationAccountStatus::Active ? BadgeTone::Good : BadgeTone::Quiet,
                        )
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

    private function disconnectForm(IntegrationAccountData $account): Component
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

    private function retryForm(IntegrationAccountData $account): Component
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

    private function actionForm(string $key, LayoutFormData $form, string $label): Component
    {
        return LayoutForm::build()
            ->key($key)
            ->form($form)
            ->style(FormStyle::Inline)
            ->children(
                LayoutAction::build()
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
    private function noTunnel(IntegrationServiceData $service): Component
    {
        $settings = route('settings.settings', ['section' => 'tunnel', 'back' => 'integrations'], false);

        return LayoutNotice::build()
            ->key('no-tunnel')
            ->style(NoticeStyle::Callout)
            ->title('No tunnel is set up')
            ->detail("After you authorize {$service->label}, it sends you back to this journal at a public https "
                .'address, and this journal has none yet. Set up a tunnel, and Connect comes back here.')
            ->children(
                LayoutAction::build()
                    ->key('set-up-tunnel')
                    ->label('Set up the tunnel')
                    ->action(LayoutActionData::build()->href($settings)->finish())
                    ->style(ActionStyle::Bordered)
                    ->finish(),
            )
            ->finish();
    }

    private function attemptLine(IntegrationAttemptData $attempt): Component
    {
        return LayoutText::build()
            ->key("attempt-{$attempt->id}")
            ->text(self::ATTEMPT_WORDS[$attempt->phase->value] ?? $attempt->reason)
            ->style(TextStyle::Muted)
            ->finish();
    }

    /**
     * @param  list<IntegrationAccountData>  $accounts
     */
    private function connectPart(IntegrationServiceData $service, array $accounts): Component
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

        return IntegrationConnectPart::from(['key' => 'connect', 'props' => $props]);
    }

    private function markOf(IntegrationServiceData $service, TextStyle $style): Component
    {
        return LayoutText::build()->key('mark')->text($service->key)->style($style)->finish();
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
