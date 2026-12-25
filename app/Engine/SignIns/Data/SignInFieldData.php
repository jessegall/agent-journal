<?php

declare(strict_types=1);

namespace App\Engine\SignIns\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One field of a form someone signs in to a service with.
 */
#[TypeScript]
final class SignInFieldData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $label
     * @param  bool  $isSecret  whether what is typed stays hidden
     * @param  bool  $isAskedLater  whether it is only asked once the service needs it
     * @param  Option<string>  $note  what to know before it is filled in
     */
    public function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly bool $isSecret = false,
        public readonly bool $isAskedLater = false,
        public readonly Option $note = new None(),
    ) {}
}
