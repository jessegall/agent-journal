<?php

declare(strict_types=1);

namespace App\Http\Components\Action;

use App\Http\Components\Action\Enums\ActionSize;
use App\Http\Components\Action\Enums\ActionStyle;
use App\Web\Creation\Exceptions\MissingFields;

final class LayoutActionFields
{
    private string $key;

    private LayoutActionData $action;

    private ActionStyle $style = ActionStyle::Bordered;

    private ActionSize $size = ActionSize::Normal;

    private string|null $label = null;

    private string|null $detail = null;

    public function key(string $key): self
    {
        $this->key = $key;

        return $this;
    }

    public function action(LayoutActionData $action): self
    {
        $this->action = $action;

        return $this;
    }

    public function style(ActionStyle $style): self
    {
        $this->style = $style;

        return $this;
    }

    public function size(ActionSize $size): self
    {
        $this->size = $size;

        return $this;
    }

    public function label(string|null $label): self
    {
        $this->label = $label;

        return $this;
    }

    /**
     * The name of the icon that leads the label.
     */
    public function detail(string|null $detail): self
    {
        $this->detail = $detail;

        return $this;
    }

    /**
     * The small button, led by a plus, that opens the way to make a record.
     */
    public function asCreation(): self
    {
        return $this->size(ActionSize::Small)->detail('plus');
    }

    public function finish(): LayoutAction
    {
        if (! isset($this->key)) {
            throw MissingFields::forType(LayoutAction::class, 'key');
        }

        if (! isset($this->action)) {
            throw MissingFields::forType(LayoutAction::class, 'action');
        }

        return new LayoutAction(
            key: $this->key,
            action: $this->action,
            style: $this->style,
            size: $this->size,
            text: $this->label,
            detail: $this->detail,
        );
    }
}
