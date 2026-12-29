<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Records\RecordReference;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\IntegrationToolData;
use Domain\Integrations\Dto\IntegrationItem;
use Domain\Integrations\Dto\IntegrationReadAccess;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Http\Requests\IntegrationRequest;
use Domain\Integrations\Models\IntegrationAccount;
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
            $items = $this->lists->itemsOf(IntegrationReadAccess::of($account, $permit), $tool);
        } catch (IntegrationAccountRefused $refusal) {
            return $reader->withFact($refusal->getMessage());
        }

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
