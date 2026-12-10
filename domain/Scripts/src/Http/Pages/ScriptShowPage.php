<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use Domain\Scripts\Http\Layouts\ScriptsPageLayout;
use Illuminate\Http\Request;

/**
 * One script beside the list. Opening it changes nothing.
 */
final class ScriptShowPage extends ScriptsPageLayout
{
    protected function selectedKey(Request $request): string|null
    {
        return $this->scriptId($request);
    }

    protected function props(Request $request): array
    {
        $script = $this->scripts->findOrFail($this->scriptId($request));

        return ['target' => $script->asResource()];
    }

    /**
     * The id of the script in the address.
     */
    private function scriptId(Request $request): string
    {
        return (string) $request->route('script');
    }
}
