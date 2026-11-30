<?php

declare(strict_types=1);

namespace App\Http\Components\Dialog;

use App\Http\Components\Component\Component;
use App\Http\Components\Form\LayoutForm;
use App\Web\Creation\Buildable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A dialog with the action or menu that opens it and the form it holds, which sends through its own submission.
 */
#[TypeScript]
final class LayoutDialog extends Component
{
    /** @use Buildable<LayoutDialogFields> */
    use Buildable;

    protected const string FIELDS = LayoutDialogFields::class;

    protected const string RENDERER = 'components/Dialog/LayoutDialog';

    public function __construct(
        string $key,
        public readonly LayoutDialogData $dialog,
        public readonly Component $opener,
        public readonly LayoutForm $form,
    ) {
        parent::__construct($key);
    }

    public function builtChildren(): iterable
    {
        yield $this->opener;

        yield $this->form;
    }
}
