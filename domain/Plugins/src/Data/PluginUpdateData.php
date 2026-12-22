<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The review of an update of one project: both versions, what changes, why it cannot be applied, the other projects and
 * the exact copies.
 */
#[TypeScript]
final class PluginUpdateData extends JournalData
{
    /**
     * @param  list<string>  $meta
     * @param  string  $from
     * @param  string  $to
     * @param  Option<PluginRefusalData>  $block  why the viewer cannot apply it; none while a cleared setting is all it needs
     * @param  list<PluginChangeData>  $changes
     * @param  list<PluginUpdateProjectData>  $projects  none for anyone but an owner of the journal
     * @param  list<PluginFactData>  $details
     * @param  PluginUpdateFormData  $form
     */
    public function __construct(
        public readonly array $meta,
        public readonly string $from,
        public readonly string $to,
        public readonly Option $block,
        public readonly array $changes,
        public readonly array $projects,
        public readonly array $details,
        public readonly PluginUpdateFormData $form,
    ) {}
}
