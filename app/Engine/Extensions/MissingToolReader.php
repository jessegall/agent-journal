<?php

declare(strict_types=1);

namespace App\Engine\Extensions;

use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Says why a tool that is not there is missing, when it belongs to an extension.
 */
final readonly class MissingToolReader
{
    public function __construct(private ExtensionList $list) {}

    /**
     * The line about the tool of the name; none for one no extension has.
     *
     * @param  string  $tool
     * @return Option<string>
     */
    public function reasonFor(string $tool): Option
    {
        return Extension::query()->withTool($tool)->option()->map(
            fn (Extension $extension): string => $this->lineFor($tool, $extension),
        );
    }

    /**
     * That the extension of the tool is off, or was uninstalled.
     */
    private function lineFor(string $tool, Extension $extension): string
    {
        $isInstalled = array_any(
            $this->list->installed(),
            static fn (InstalledExtension $entry): bool => $entry->package === $extension->package,
        );

        $values = [
            'tool' => $tool,
            'title' => $extension->title->getOrElse($extension->package),
        ];

        if ($isInstalled) {
            return __('prompts.missing_tool.off', $values);
        }

        return __('prompts.missing_tool.uninstalled', $values);
    }
}
