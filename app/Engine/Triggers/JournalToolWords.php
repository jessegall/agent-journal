<?php

declare(strict_types=1);

namespace App\Engine\Triggers;

use Illuminate\Support\Str;

/**
 * The words a user reads for a tool of the journal, such as Create document for documents_create.
 */
final readonly class JournalToolWords
{
    /**
     * What the tool does, then what it does it to, such as "Create task".
     */
    public static function of(string $tool): string
    {
        $words = explode('_', $tool);
        $verb = (string) array_pop($words);
        $subject = Str::singular(implode(' ', $words));

        return Str::ucfirst(trim("{$verb} {$subject}"));
    }
}
