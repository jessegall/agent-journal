<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use App\Http\Dto\ListedIntegration;

/**
 * The outside services a domain keeps itself, which stand in the list of integrations with a page of their own.
 */
interface ListedServiceSource
{
    /**
     * Those the user may see, in their order.
     *
     * @return list<ListedIntegration>
     */
    public function services(): array;

    /**
     * Whether it has the service, and the user may see it.
     */
    public function has(string $key): bool;

    /**
     * The component that draws the page of a service, which gets the content as its service.
     */
    public function component(): PageComponentData;

    /**
     * What the page of a service it has shows now.
     */
    public function contentOf(string $key): JournalData;

    /**
     * The event groups after which they are read again.
     *
     * @return list<class-string<BusMessage>>
     */
    public function reloadSignals(): array;
}
