<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Records\Attributes\ExternalId;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One check of a release by its id, with the file patterns it reads.
 */
#[TypeScript]
final class PluginCheckData extends JournalData
{
    /**
     * @param  string  $id
     * @param  list<string>  $paths
     */
    public function __construct(
        #[ExternalId('the package')]
        public readonly string $id,
        public readonly array $paths,
    ) {}
}
