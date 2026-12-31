<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Integrations\Data\AccountRepositoryData;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\IntegrationToolData;
use Domain\Integrations\Dto\IntegrationItem;
use Domain\Integrations\Dto\IntegrationReadAccess;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Enums\IntegrationListType;
use Domain\Integrations\Enums\KeyScope;
use Domain\Integrations\Http\Requests\IntegrationRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\AccountRepositoryReader;
use Domain\Integrations\Support\IntegrationClient;
use Domain\Integrations\Support\IntegrationListReader;
use Domain\Integrations\Support\UserAccess;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads the list the address names with the viewer's own account.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class IntegrationListResolver implements PageResolver, PlacedResolver
{
    public function __construct(
        private IntegrationRequest $request,
        private IntegrationListReader $lists,
        private AccountRepositoryReader $repositories,
        private UserAccess $access,
        private CurrentActor $current,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return RecordReference::of($this->request->account());
    }

    /**
     * The list's items under a line back to the account, or what keeps it from being read; not found for a
     * list its service's pages do not show.
     */
    #[Override]
    public function resolve(): RecordReaderData
    {
        $account = $this->request->account();
        $service = $this->shownServiceOf($account);
        $tool = $service->tool($this->request->listKey());
        $accountHref = route('integrations.show', $account->id);
        $back = ReaderLineData::linkingTo($service->name, $account->connectedLogin(), $accountHref);

        $reader = RecordReaderData::titled($tool->label())->withIcon($service->icon())
            ->withSection(__('integrations.lists.account'), [$back]);

        return $this->withItems($reader, $account, $tool);
    }

    /**
     * The service of the account, when its pages show the list.
     *
     * @param  IntegrationAccount  $account
     * @return IntegrationManifestData
     *
     * @throws NotFoundHttpException
     */
    private function shownServiceOf(IntegrationAccount $account): IntegrationManifestData
    {
        $key = $this->request->listKey();

        return $account->approvedService()
            ->filter(static fn (IntegrationManifestData $service): bool => $service->showsList($key))
            ->getOrThrow(new NotFoundHttpException());
    }

    /**
     * The reader with the first items of the list, or with what keeps it from being read.
     */
    private function withItems(
        RecordReaderData $reader,
        IntegrationAccount $account,
        IntegrationToolData $tool,
    ): RecordReaderData {
        try {
            $account->assertReadable();

            $permit = $this->access->permitFor($this->current->actor(), $account);

            // A limited token's repositories take a request for each public one, so a worker reads them.
            $items = $this->itemsOf($account, $permit, $tool);
        } catch (DomainRefusal $refusal) {
            return $reader->withFact($refusal->getMessage());
        }

        foreach ($items as $listed) {
            return $this->withListed($reader, $listed);
        }

        return $reader->withFact(__('integrations.provider_read.pending'));
    }

    /**
     * The list items, read by a worker when a limited token needs several public repository requests.
     *
     * @param  IntegrationAccount  $account
     * @param  KeyPermit  $permit
     * @param  IntegrationToolData  $tool
     * @return Option<list<IntegrationItem>>
     */
    private function itemsOf(
        IntegrationAccount $account,
        KeyPermit $permit,
        IntegrationToolData $tool,
    ): Option {
        if ($this->isLimitedRepositoryList($account, $tool)) {
            return $this->readByWorker($permit);
        }

        return $this->readNow($account, $permit, $tool);
    }

    /**
     * Whether the list is the repositories of a token its user limited.
     */
    private function isLimitedRepositoryList(IntegrationAccount $account, IntegrationToolData $tool): bool
    {
        return $tool->type === IntegrationListType::Repositories
            && $account->asResource()->keyScope->filter(
                static fn (KeyScope $scope): bool => $scope === KeyScope::Limited,
            )->isDefined();
    }

    /**
     * The first items of the list, read now.
     *
     * @param  IntegrationAccount  $account
     * @param  KeyPermit  $permit
     * @param  IntegrationToolData  $tool
     * @return Option<list<IntegrationItem>>
     */
    private function readNow(IntegrationAccount $account, KeyPermit $permit, IntegrationToolData $tool): Option
    {
        $access = IntegrationReadAccess::of($account, $permit);

        return new Some($this->lists->itemsOf($access, $tool));
    }

    /**
     * The first repositories the account was given, with their line under them; none while a worker reads them.
     *
     * @param  KeyPermit  $permit
     * @return Option<list<IntegrationItem>>
     */
    private function readByWorker(KeyPermit $permit): Option
    {
        return $this->repositories->repositoriesOf($permit)->map(self::firstItemsOf(...));
    }

    /**
     * The first of the repositories as items of a list.
     *
     * @param  list<AccountRepositoryData>  $repositories
     * @return list<IntegrationItem>
     */
    private static function firstItemsOf(array $repositories): array
    {
        $first = array_slice($repositories, 0, IntegrationClient::ITEM_LIMIT);

        return array_map(self::itemOf(...), $first);
    }

    /**
     * A repository by its name, with its line under it.
     */
    private static function itemOf(AccountRepositoryData $repository): IntegrationItem
    {
        return new IntegrationItem($repository->fullName, $repository->line);
    }

    /**
     * The reader with the items, or with a line that there are none.
     *
     * @param  RecordReaderData  $reader
     * @param  list<IntegrationItem>  $items
     * @return RecordReaderData
     */
    private function withListed(RecordReaderData $reader, array $items): RecordReaderData
    {

        if ($items === []) {
            return $reader->withFact(__('integrations.lists.empty'));
        }

        $lines = array_map(self::lineOf(...), $items);

        return $reader->withSection(__('integrations.lists.first'), $lines);
    }

    /**
     * An item with its detail under its title.
     */
    private static function lineOf(IntegrationItem $item): ReaderLineData
    {
        return ReaderLineData::withLineUnder($item->title, $item->detail);
    }
}
