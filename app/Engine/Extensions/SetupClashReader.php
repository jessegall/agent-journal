<?php

declare(strict_types=1);

namespace App\Engine\Extensions;

use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\Reading\ExtensionName;
use App\Engine\Options\Option;
use App\Engine\Setups\SetupRegistry;

/**
 * Reads what is wrong with the keys of the setups that extensions add.
 */
final readonly class SetupClashReader
{
    public function __construct(
        private SetupRegistry $setups,
        private ExtensionList $extensions,
    ) {}

    /**
     * A line for each setup whose key is taken, or is not the key of the installed extension that adds it.
     *
     * @return list<string>
     */
    public function lines(): array
    {
        $taken = SetupRegistry::OWN_KEYS;
        $lines = [];

        foreach ($this->setups->added() as $added) {
            $key = $added->setup->key;

            if (in_array($key, $taken, true)) {
                $lines[] = __('core.engine.extensions.setup_clash.lines.two_setups_have', [
                    'domain' => $added->domain,
                    'key' => $key,
                ]);
            }

            foreach ($this->neededKeyOf($added->domain) as $needed) {
                if ($needed !== $key) {
                    $lines[] = __('core.engine.extensions.setup_clash.lines.its_setup_has', [
                        'domain' => $added->domain,
                        'key' => $key,
                        'needed' => $needed,
                    ]);
                }
            }

            $taken[] = $key;
        }

        return $lines;
    }

    /**
     * The key the setup of an installed extension must have; none for a domain that was not installed.
     *
     * @param  string  $domain
     * @return Option<string>
     */
    private function neededKeyOf(string $domain): Option
    {
        $installed = array_find(
            $this->extensions->installed(),
            static fn (InstalledExtension $entry): bool => $entry->domain === $domain,
        );

        return Option::fromValue($installed)
            ->flatMap(static fn (InstalledExtension $entry): Option => ExtensionName::of($entry->package))
            ->map(static fn (ExtensionName $name): string => $name->key);
    }
}
