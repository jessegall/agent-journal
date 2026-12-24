<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use Tests\Support\SwitchesPages;

/**
 * Requests the chats that stand open over every page as a browser tab does, apart from any page.
 */
trait OpensChatWindows
{
    use SwitchesPages;

    /**
     * What a read of the names at the address of the tab gives.
     *
     * @param  string  $names
     * @param  array<string, string>  $query
     * @param  array<string, string>  $headers
     * @return array<string, mixed>
     */
    private function tabValues(string $names, array $query = [], array $headers = []): array
    {
        $shown = $this->openWhole(route('settings'));

        $this->withHeaders($headers);

        return $this->reload($shown, $names, route('tab.read', $query))->assertOk()->json();
    }
}
