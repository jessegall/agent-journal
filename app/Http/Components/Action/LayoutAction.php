<?php

declare(strict_types=1);

namespace App\Http\Components\Action;

use App\Exceptions\LayoutRefused;
use App\Http\Components\Action\Enums\ActionSize;
use App\Http\Components\Action\Enums\ActionStyle;
use App\Http\Components\Component\Component;
use App\Web\Creation\Buildable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A button or link with its label, led by the icon its detail names, and where it leads; one that submits stands
 * inside a form.
 */
#[TypeScript]
final class LayoutAction extends Component
{
    /** @use Buildable<LayoutActionFields> */
    use Buildable;

    protected const string FIELDS = LayoutActionFields::class;

    protected const string RENDERER = 'components/Action/LayoutAction';

    public function __construct(
        string $key,
        public readonly LayoutActionData $action,
        public readonly ActionStyle $style = ActionStyle::Bordered,
        public readonly ActionSize $size = ActionSize::Normal,
        public readonly string|null $text = null,
        public readonly string|null $detail = null,
    ) {
        parent::__construct($key);
    }

    public function assertContent(string $path, bool $isInForm): void
    {
        if ($this->action->submits && ! $isInForm) {
            throw LayoutRefused::submitOutsideForm($path);
        }
    }
}
