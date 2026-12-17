<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Data\WayData;
use App\Http\Layouts\ListPageLayout;
use Domain\Integrations\Data\ManifestDiagnosticData;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use Override;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every integration account of every service, newest number first: the list every integrations page shows.
 *
 * @extends ListPageLayout<IntegrationAccount>
 */
abstract class IntegrationsPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(IntegrationRegistry::class)]
    public IntegrationRegistry $services;

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function title(): string
    {
        return __('integrations.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function query(): ListQuery
    {
        return new ListQuery(IntegrationAccount::query()->newestNumberFirst());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Connections,
            'title' => __('integrations.empty_notice.title'),
            'text' => __('integrations.empty_notice.text'),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function actions(): PageActionSetData
    {
        $offered = $this->offeredProviders();

        if ($offered === []) {
            return PageActionSetData::none();
        }

        $primary = PageActionData::visit(__('integrations.actions.label'), $offered[0]->connectHref());
        $others = array_map(self::connectActionOf(...), array_slice($offered, 1));

        if ($others === []) {
            return PageActionSetData::withPrimary($primary);
        }

        return PageActionSetData::withOptions($primary, $others);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function ways(): array
    {
        return array_map(self::wayOf(...), $this->offeredProviders());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function note(): Option
    {
        $lines = array_map(self::lineOf(...), $this->services->diagnostics());

        return Option::fromValue(implode(' ', $lines))->filterNot(self::isEmpty(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function landingLine(): Option
    {
        $connected = IntegrationAccount::query()->withStatus(IntegrationAccountStatus::Connected)->count();
        $waiting = IntegrationAccount::query()->withStatus(IntegrationAccountStatus::Waiting)->count();

        return new Some(__('integrations.landing.line', ['connected' => $connected, 'waiting' => $waiting]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function landingSections(): array
    {
        $waiting = self::accountLinesWith(IntegrationAccountStatus::Waiting);
        $connected = self::accountLinesWith(IntegrationAccountStatus::Connected);

        return [
            ReaderSectionData::counted(__('integrations.landing.needs_you'), $waiting),
            ReaderSectionData::counted(__('integrations.landing.connected'), $connected),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function listHref(): string
    {
        return route('integrations.index');
    }

    /**
     * The services a checked service file offers, in the order of the provider cases.
     *
     * @return list<IntegrationProvider>
     */
    private function offeredProviders(): array
    {
        $offered = [];

        foreach (IntegrationProvider::cases() as $provider) {
            if ($this->isOffered($provider)) {
                $offered[] = $provider;
            }
        }

        return $offered;
    }

    /**
     * Whether a checked service file offers the provider.
     */
    private function isOffered(IntegrationProvider $provider): bool
    {
        return $this->services->find($provider->value)->isDefined();
    }

    /**
     * The diagnostic as a person reads it.
     */
    private static function lineOf(ManifestDiagnosticData $diagnostic): string
    {
        return $diagnostic->line();
    }

    /**
     * Whether the text is empty.
     */
    private static function isEmpty(string $text): bool
    {
        return $text === '';
    }

    /**
     * Connecting an account of the service.
     */
    private static function connectActionOf(IntegrationProvider $provider): PageActionData
    {
        return PageActionData::visit($provider->label(), $provider->connectHref());
    }

    /**
     * The service as a card on the start and landing pages.
     */
    private static function wayOf(IntegrationProvider $provider): WayData
    {
        return WayData::of($provider->icon(), self::connectActionOf($provider), $provider->line());
    }

    /**
     * An account with its service and state under it, and Open.
     */
    private static function accountLineOf(IntegrationAccount $account): ReaderLineData
    {
        $open = PageActionData::visit(__('integrations.landing.open'), route('integrations.show', $account->id));

        $line = __('integrations.landing.account_line', [
            'provider' => $account->provider->label(),
            'status' => $account->status->label(),
        ]);

        $name = $account->login->getOrElse($account->provider->label());

        return ReaderLineData::withLineAndAction($name, $line, $open);
    }

    /**
     * The accounts in the status, newest first, as lines of the landing page.
     *
     * @param  IntegrationAccountStatus  $status
     * @return list<ReaderLineData>
     */
    private static function accountLinesWith(IntegrationAccountStatus $status): array
    {
        $accounts = IntegrationAccount::query()->withStatus($status)->newestNumberFirst()->get();

        return $accounts->map(self::accountLineOf(...))->values()->all();
    }
}
