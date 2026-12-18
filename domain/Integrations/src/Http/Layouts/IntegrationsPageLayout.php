<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Data\WayData;
use App\Http\Layouts\ListPageLayout;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\ManifestDiagnosticData;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use Override;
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
    final protected function query(): ListSource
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
     * The services a checked service file offers, sorted by key.
     *
     * @return list<IntegrationManifestData>
     */
    private function offeredProviders(): array
    {
        return $this->services->all();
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
        return Option::fromText($text)->isEmpty();
    }

    /**
     * Connecting an account of the service.
     */
    private static function connectActionOf(IntegrationManifestData $service): PageActionData
    {
        return PageActionData::visit($service->name, $service->connectHref());
    }

    /**
     * The service as a card on the start and landing pages.
     */
    private static function wayOf(IntegrationManifestData $service): WayData
    {
        return WayData::of($service->icon(), self::connectActionOf($service), $service->line());
    }

    /**
     * An account with its service and state under it, and Open.
     */
    private static function accountLineOf(IntegrationAccount $account): ReaderLineData
    {
        $open = PageActionData::visit(__('integrations.landing.open'), route('integrations.show', $account->id));

        $line = __('integrations.landing.account_line', [
            'recipient' => $account->recipient_name,
            'state' => $account->readiness()->label(),
        ]);

        return ReaderLineData::withLineAndAction($account->title(), $line, $open);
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
