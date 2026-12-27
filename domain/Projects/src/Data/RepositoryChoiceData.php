<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A repository a user can choose for a new project: its address, its name and a line on it.
 */
#[TypeScript]
final class RepositoryChoiceData extends JournalData
{
    /**
     * @param  string  $value  its address on the web
     * @param  string  $label
     * @param  string  $note
     */
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly string $note,
    ) {}
}
