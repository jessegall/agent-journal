<?php

declare(strict_types=1);

namespace App\Http\Components\Dialog;

use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Component\Component;
use App\Http\Components\Form\LayoutForm;
use App\Http\Components\Form\LayoutFormData;
use App\Http\Components\Menu\LayoutMenu;
use App\Web\Creation\Exceptions\MissingFields;

final class LayoutDialogFields
{
    private string $key;

    private LayoutDialogData $dialog;

    private LayoutAction|LayoutMenu $opener;

    private LayoutForm $form;

    public function key(string $key): self
    {
        $this->key = $key;

        return $this;
    }

    public function dialog(LayoutDialogData $dialog): self
    {
        $this->dialog = $dialog;

        return $this;
    }

    public function opener(LayoutAction|LayoutMenu $opener): self
    {
        $this->opener = $opener;

        return $this;
    }

    /**
     * The dialog's form: its fields, then a row of its footer's actions.
     *
     * @param  list<Component>  $fields
     * @param  list<Component>  $footer
     */
    public function sheet(LayoutFormData $form, array $fields, array $footer): self
    {
        $actions = LayoutBox::build()->key('footer')->style(BoxStyle::Row)->children(...$footer)->finish();

        $this->form = LayoutForm::build()->key('form')->form($form)->children(...[...$fields, $actions])->finish();

        return $this;
    }

    public function finish(): LayoutDialog
    {
        if (! isset($this->key)) {
            throw MissingFields::forType(LayoutDialog::class, 'key');
        }

        if (! isset($this->dialog)) {
            throw MissingFields::forType(LayoutDialog::class, 'dialog');
        }

        if (! isset($this->opener)) {
            throw MissingFields::forType(LayoutDialog::class, 'opener');
        }

        if (! isset($this->form)) {
            throw MissingFields::forType(LayoutDialog::class, 'form');
        }

        return new LayoutDialog(
            key: $this->key,
            dialog: $this->dialog,
            opener: $this->opener,
            form: $this->form,
        );
    }
}
