<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What an update of a project is confirmed with: where it is sent, the copy and the revision that were reviewed, whether
 * it approves the release too, and the settings that have to be cleared first.
 */
#[TypeScript]
final class PluginUpdateFormData extends JournalData
{
    /**
     * @param  string  $href
     * @param  string  $digest
     * @param  int  $seenRevision
     * @param  bool  $isApproving
     * @param  bool  $isReady
     * @param  list<string>  $misfits  the keys of the settings the release does not accept
     * @param  string  $settingsHref
     */
    public function __construct(
        public readonly string $href,
        public readonly string $digest,
        public readonly int $seenRevision,
        public readonly bool $isApproving,
        public readonly bool $isReady,
        public readonly array $misfits,
        public readonly string $settingsHref,
    ) {}
}
