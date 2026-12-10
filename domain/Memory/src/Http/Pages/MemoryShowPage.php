<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Pages;

use Domain\Memory\Http\Layouts\MemoryPageLayout;
use Illuminate\Http\Request;

/**
 * One memory beside the list. Opening it changes nothing.
 */
final class MemoryShowPage extends MemoryPageLayout
{
    protected function selectedKey(Request $request): string|null
    {
        return $this->memoryId($request);
    }

    protected function props(Request $request): array
    {
        $memory = $this->memories->findOrFail($this->memoryId($request));

        return ['target' => $memory->asResource()];
    }

    /**
     * The id of the memory in the address.
     */
    private function memoryId(Request $request): string
    {
        return (string) $request->route('memory');
    }
}
