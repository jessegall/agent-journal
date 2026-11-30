<?php

declare(strict_types=1);

namespace App\Http\Components\Form;

use App\Http\Components\Component\Component;
use App\Http\Components\Form\Enums\FormStyle;
use App\Web\Creation\Buildable;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A form that sends its fields to its one registered action: stacked, inline, or live, sending itself a moment after
 * a change. The fields and submit buttons it holds bind to it.
 */
#[TypeScript]
final class LayoutForm extends Component
{
    /** @use Buildable<LayoutFormFields> */
    use Buildable;

    protected const string FIELDS = LayoutFormFields::class;

    protected const string RENDERER = 'components/Form/LayoutForm';

    /** @param list<Component> $children */
    public function __construct(
        string $key,
        public readonly LayoutFormData $form,
        public readonly FormStyle $style = FormStyle::Stack,
        #[DataCollectionOf(Component::class)]
        public readonly array $children = [],
    ) {
        parent::__construct($key);
    }

    public function builtChildren(): iterable
    {
        return $this->children;
    }

    public function hostsFields(): bool
    {
        return true;
    }
}
