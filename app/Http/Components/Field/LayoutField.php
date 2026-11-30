<?php

declare(strict_types=1);

namespace App\Http\Components\Field;

use App\Http\Components\Component\Component;
use App\Http\Components\Field\Enums\FieldStyle;
use App\Web\Creation\Buildable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A field with its label, its hint in the detail, and its binding: inside a form it edits that form's value, elsewhere
 * it filters its own window.
 */
#[TypeScript]
final class LayoutField extends Component
{
    /** @use Buildable<LayoutFieldFields> */
    use Buildable;

    protected const string FIELDS = LayoutFieldFields::class;

    protected const string RENDERER = 'components/Field/LayoutField';

    public function __construct(
        string $key,
        public readonly LayoutFieldData $field,
        public readonly FieldStyle $style = FieldStyle::Search,
        public readonly string|null $text = null,
        public readonly string|null $detail = null,
    ) {
        parent::__construct($key);
    }
}
