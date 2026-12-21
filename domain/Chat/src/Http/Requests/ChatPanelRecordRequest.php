<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Http\Requests\RecordRequest;
use Domain\Chat\Attributes\ListsRecords;
use Domain\Chat\Http\Requests\Concerns\ClosesPanelOfMissingRecord;
use Domain\Chat\Support\RecordPanelRegistry;
use Override;

/**
 * A request about the record open in the panel beside a chat.
 */
final class ChatPanelRecordRequest extends RecordRequest
{
    use ClosesPanelOfMissingRecord;

    /**
     * The record the address names, of the type of its tab; the chat alone when it does not exist.
     */
    #[Override]
    public function record(): RootModel
    {
        $route = $this->route();
        $routeName = (string) $route?->getName();

        return $this->makeApi(RecordPanelRegistry::class)
            ->listPageOfRoute($routeName)
            ->flatMap($this->recordOfTab(...))
            ->getOrThrow($this->closedPanel());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function routeParameter(): string
    {
        return self::PANEL_PARAMETER;
    }

    /**
     * The record with the id of the address, of the type the tab lists.
     *
     * @param  class-string  $page
     * @return Option<RootModel>
     */
    private function recordOfTab(string $page): Option
    {
        $reference = RecordReference::to(ListsRecords::of($page)->model, $this->recordId());

        return $this->makeApi(RecordTypeRegistry::class)->findRecord($reference);
    }
}
