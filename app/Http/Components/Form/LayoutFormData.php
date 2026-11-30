<?php

declare(strict_types=1);

namespace App\Http\Components\Form;

use App\Settings\Enums\ActionMethod;
use App\Web\Creation\Buildable;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a layout form sends: one registered action of the reader's own domain with its method, address and unchanged
 * values, whether it keys an unanswered submission or holds what the viewer saw, and its confirmation and Undo.
 */
#[TypeScript]
final class LayoutFormData extends Data
{
    /**
     * @use Buildable<LayoutFormDataFields>
     */
    use Buildable;

    protected const string FIELDS = LayoutFormDataFields::class;

    /**
     * @param  array<string, string|int>  $fixed
     */
    public function __construct(
        public readonly ActionMethod $method,
        public readonly string $href,
        public readonly array $fixed = [],
        public readonly bool $isKeyed = false,
        public readonly string|Optional $confirmation = new Optional(),
        public readonly string|Optional $confirmed = new Optional(),
        public readonly self|Optional $undo = new Optional(),
        public readonly bool $holdsSeen = false,
    ) {}
}
