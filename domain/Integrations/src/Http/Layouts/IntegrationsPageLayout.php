<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Attributes\Dialog;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\ListPageItemData;
use App\Http\Data\ListSectionData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Data\WayData;
use App\Http\Dto\ListedIntegration;
use App\Http\Enums\IconStatus;
use App\Http\Layouts\ListPageLayout;
use App\Http\Support\ListedServiceReader;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\ManifestDiagnostic;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Enums\IntegrationSection;
use Domain\Integrations\Enums\IntegrationSource;
use Domain\Integrations\Http\Dialogs\AccountTokenDialog;
use Domain\Integrations\Http\Dialogs\AddIntegrationDialog;
use Domain\Integrations\Http\Dialogs\ChangeReviewDialog;
use Domain\Integrations\Http\Dialogs\GitServerDialog;
use Domain\Integrations\Http\Dialogs\LimitChatsDialog;
use Domain\Integrations\Http\Dialogs\ProposalReadingDialog;
use Domain\Integrations\Http\Dialogs\ProposalReviewDialog;
use Domain\Integrations\Http\Dialogs\ReadApprovalDialog;
use Domain\Integrations\Http\Dialogs\ServiceReviewDialog;
use Domain\Integrations\Http\Dialogs\ServiceSignInDialog;
use Domain\Integrations\Http\Dialogs\ServiceSourceDialog;
use Domain\Integrations\Http\Dialogs\ServiceTokenDialog;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The integration accounts the viewer may see, newest number first: the list every integrations page shows. A user sees
 * their own, and the owner of the journal every user's, each with whose it is.
 *
 * @extends ListPageLayout<IntegrationAccount>
 */
#[Dialog(
    AddIntegrationDialog::class,
    ServiceTokenDialog::class,
    GitServerDialog::class,
    AccountTokenDialog::class,
    LimitChatsDialog::class,
    ReadApprovalDialog::class,
    ServiceSourceDialog::class,
    ServiceSignInDialog::class,
    ServiceReviewDialog::class,
    ProposalReadingDialog::class,
    ProposalReviewDialog::class,
    ChangeReviewDialog::class,
)]
abstract class IntegrationsPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(IntegrationRegistry::class)]
    public IntegrationRegistry $services;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Hidden, FromContainer(ListedServiceReader::class)]
    public ListedServiceReader $listedServices;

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
        return new ListQuery($this->visibleAccounts()->newestNumberFirst());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function resultReloadSignals(): array
    {
        return [...parent::resultReloadSignals(), ...$this->listedServices->reloadSignals()];
    }

    /**
     * The services that come with the journal, those a search names while there is one.
     *
     * @return list<ListPageItemData>
     */
    #[Override]
    final protected function itemsOnTop(): array
    {
        return array_map(self::itemOfService(...), $this->foundServices());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function sections(int $total): array
    {
        $builtIn = IntegrationSection::BuiltIn;
        $added = IntegrationSection::Added;

        return [
            ListSectionData::of($builtIn, $builtIn->label(), count($this->foundServices())),
            ListSectionData::ofRest($added, $added->label(), $total),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function sectionOf(object $record): Option
    {
        return new Some(IntegrationSection::Added);
    }

    /**
     * The services whose name holds the words of the search.
     *
     * @return list<ListedIntegration>
     */
    private function foundServices(): array
    {
        $services = $this->listedServices->all();

        foreach (Option::fromValue($this->searchWords()) as $words) {
            $services = array_filter($services, static fn (ListedIntegration $service): bool => $service->isNamed($words));
        }

        return array_values($services);
    }

    /**
     * The service as an item of the list.
     */
    private static function itemOfService(ListedIntegration $service): ListPageItemData
    {
        $item = ListPageItemData::atRoute($service->key, $service->name, $service->icon, 'integrations.services.show')
            ->withLine($service->line)
            ->inSection(IntegrationSection::BuiltIn);

        if (! $service->needsUser) {
            return $item;
        }

        return $item->withIconStatus(IconStatus::Waiting, __('core.frontend.words.needs_you'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(
            Icon::Connections,
            __('integrations.empty_notice.title'),
            __('integrations.empty_notice.text'),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function actions(): PageActionSetData
    {
        return PageActionSetData::withPrimary(
            PageActionData::dialog(
                __('integrations.actions.label'),
                DialogReferenceData::to(AddIntegrationDialog::class),
            ),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function ways(): array
    {
        return [
            ...array_map(self::wayOf(...), $this->services->all()),
            ...array_map(self::sourceWayOf(...), IntegrationSource::cases()),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function note(): Option
    {
        $lines = array_map(self::lineOf(...), $this->services->diagnostics());

        return Option::fromValue(implode(' ', $lines));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function landingLine(): Option
    {
        $connected = $this->visibleAccounts()->withStatus(IntegrationAccountStatus::Connected)->count();
        $waiting = $this->visibleAccounts()->withStatus(IntegrationAccountStatus::Waiting)->count();

        return new Some(__('integrations.landing.line', [
            'connected' => $connected,
            'waiting' => $waiting,
        ]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function landingSections(): array
    {
        $waiting = $this->accountLinesWith(IntegrationAccountStatus::Waiting);
        $connected = $this->accountLinesWith(IntegrationAccountStatus::Connected);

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
     * The diagnostic as a user reads it.
     */
    private static function lineOf(ManifestDiagnostic $diagnostic): string
    {
        return $diagnostic->line();
    }

    /**
     * Connecting an account of the service.
     */
    private static function connectActionOf(IntegrationManifestData $service): PageActionData
    {
        return PageActionData::dialog($service->name, $service->connectDialog());
    }

    /**
     * The service as a card on the start and landing pages.
     */
    private static function wayOf(IntegrationManifestData $service): WayData
    {
        return WayData::of($service->icon(), self::connectActionOf($service), $service->line());
    }

    /**
     * Describing a service of one's own as a card on the start and landing pages.
     */
    private static function sourceWayOf(IntegrationSource $source): WayData
    {
        $dialog = DialogReferenceData::forRecord(ServiceSourceDialog::class, $source->value);

        return WayData::of(Icon::Connections, PageActionData::dialog($source->label(), $dialog), $source->line());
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
     * The accounts in the status the viewer may see, newest first, as lines of the landing page.
     *
     * @param  IntegrationAccountStatus  $status
     * @return list<ReaderLineData>
     */
    private function accountLinesWith(IntegrationAccountStatus $status): array
    {
        $accounts = $this->visibleAccounts()->withStatus($status)->newestNumberFirst()->get();

        return $accounts->map(self::accountLineOf(...))->values()->all();
    }

    /**
     * The accounts the viewer may see, each with the service its owner described with it.
     *
     * @return ModelQuery<IntegrationAccount>
     */
    private function visibleAccounts(): ModelQuery
    {
        return IntegrationAccount::query()->loadingDescribedService()->visibleTo($this->current->actor());
    }
}
