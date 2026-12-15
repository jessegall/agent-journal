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
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Models\IntegrationAccount;
use Override;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Every integration account of every service, newest number first: the list every integrations page shows.
 *
 * @extends ListPageLayout<IntegrationAccount>
 */
abstract class IntegrationsPageLayout extends ListPageLayout
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function title(): string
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
        $firstProvider = IntegrationProvider::cases()[0];
        $primary = PageActionData::visit(__('integrations.actions.label'), $firstProvider->connectHref());

        return PageActionSetData::withPrimary($primary);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function ways(): array
    {
        return array_map(self::wayOf(...), IntegrationProvider::cases());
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
        $others = array_map(self::providerLineOf(...), IntegrationProvider::cases());

        return [
            ReaderSectionData::counted(__('integrations.landing.needs_you'), $waiting),
            ReaderSectionData::counted(__('integrations.landing.connected'), $connected),
            ReaderSectionData::from(['title' => __('integrations.landing.add_another'), 'lines' => $others]),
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
     * The service with what connecting it does under it, and Connect.
     */
    private static function providerLineOf(IntegrationProvider $provider): ReaderLineData
    {
        $connect = PageActionData::visit(__('integrations.landing.connect'), $provider->connectHref());

        return ReaderLineData::from(['text' => $provider->label(), 'line' => $provider->line(), 'action' => $connect]);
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
