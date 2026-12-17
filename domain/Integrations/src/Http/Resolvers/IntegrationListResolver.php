<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Integrations\Data\IntegrationItemData;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Http\Requests\IntegrationRequest;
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
     * person's account or a list its service's pages do not show.
     */
    #[Override]
    public function resolve(): RecordReaderData
    {
        $account = $this->request->record();
        $key = $this->request->listKey();
        $isOwn = $account->actor_id === $this->current->actor()->getKey();

        $service = $account->approvedService()
            ->filter(static fn (IntegrationManifestData $found): bool => $found->showsList($key));

        if (! $isOwn || $service->isEmpty()) {
            throw new NotFoundHttpException();
        }

        $offered = $service->get();
        $tool = $offered->tool($key);
        $accountHref = route('integrations.show', $account->id);
        $back = ReaderLineData::linkingTo($offered->name, $account->login->getOrElse(''), $accountHref);

        $reader = RecordReaderData::titled($tool->label())->withIcon($offered->icon())
            ->withSection(__('integrations.lists.account'), [$back]);

        try {
            $items = $this->lists->itemsOf($account, $tool, '');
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
    private static function lineOf(IntegrationItemData $item): ReaderLineData
    {
        return ReaderLineData::withLineUnder($item->title, $item->detail);
    }
}
