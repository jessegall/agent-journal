<?php

declare(strict_types=1);

namespace App\Http\Components\Form;

use App\Http\Components\Component\Component;
use App\Http\Components\Form\Enums\FormStyle;
use App\Web\Creation\Exceptions\MissingFields;

final class LayoutFormFields
{
    private string $key;

    private LayoutFormData $form;

    private FormStyle $style = FormStyle::Stack;

    /** @var list<Component> */
    private array $children = [];

    public function key(string $key): self
    {
        $this->key = $key;

        return $this;
    }

    public function form(LayoutFormData $form): self
    {
        $this->form = $form;

        return $this;
    }

    public function style(FormStyle $style): self
    {
        $this->style = $style;

        return $this;
    }

    public function children(Component ...$children): self
    {
        $this->children = array_values($children);

        return $this;
    }

    public function finish(): LayoutForm
    {
        if (! isset($this->key)) {
            throw MissingFields::forType(LayoutForm::class, 'key');
        }

        if (! isset($this->form)) {
            throw MissingFields::forType(LayoutForm::class, 'form');
        }

        return new LayoutForm(
            key: $this->key,
            form: $this->form,
            style: $this->style,
            children: $this->children,
        );
    }
}
