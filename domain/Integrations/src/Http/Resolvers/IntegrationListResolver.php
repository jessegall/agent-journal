<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\IntegrationToolData;
use Domain\Integrations\Dto\IntegrationItem;
use Domain\Integrations\Dto\IntegrationReadAccess;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Http\Requests\IntegrationRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\IntegrationListReader;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads the list the address names with the viewer's own account.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class IntegrationListResolver implements PageResolver
{
    public function __construct(
        private IntegrationRequest $request,
        private CurrentActor $current,
        private IntegrationListReader $lists,
    ) {}

    /**
     * The list's items under a line back to the account, or what keeps it from being read; not found for another
     * user's account or a list its service's pages do not show.
     */
    #[Override]
    public function resolve(): RecordReaderData
    {
        $account = $this->request->record();
        $service = $this->shownServiceOf($account);
        $tool = $service->tool($this->request->listKey());
        $accountHref = route('integrations.show', $account->id);
        $back = ReaderLineData::linkingTo($service->name, $account->connectedLogin(), $accountHref);

        $reader = RecordReaderData::titled($tool->label())->withIcon($service->icon())
            ->withSection(__('integrations.lists.account'), [$back]);

        return $this->withItems($reader, $account, $tool);
    }

    /**
     * The service of the viewer's own account, when its pages show the list.
     *
     * @param  IntegrationAccount  $account
     * @return IntegrationManifestData
     *
     * @throws NotFoundHttpException
     */
    private function shownServiceOf(IntegrationAccount $account): IntegrationManifestData
    {
        $key = $this->request->listKey();

        if ($account->actor_id !== $this->current->actor()->actorId()) {
            throw new NotFoundHttpException();
        }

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
            $items = $this->lists->itemsOf(IntegrationReadAccess::of($account), $tool);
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
