<?php

declare(strict_types=1);

namespace App\Http\Navigation\Layout;

use App\Http\Creation\Exceptions\MissingFields;
use App\Http\Navigation\Enums\Icon;
use App\Http\Navigation\Layout\Data\LayoutMenuItemData;
use App\Http\Navigation\Layout\Data\MenuConfirmationData;
use App\Http\Navigation\Layout\Data\MenuCopyData;
use App\Http\Navigation\Layout\Data\MenuDialogData;
use App\Http\Navigation\Layout\Data\MenuRouteData;
use Spatie\LaravelData\Optional;

final class LayoutMenuItemDataFields
{
    private string $key;

    private string $label;

    private MenuRouteData|MenuDialogData|MenuCopyData $operation;

    private Icon|Optional $icon;

    private string|Optional $disabledReason;

    private MenuConfirmationData|Optional $confirmation;

    public function __construct()
    {
        $this->icon = Optional::create();
        $this->disabledReason = Optional::create();
        $this->confirmation = Optional::create();
    }

    public function key(string $key): self
    {
        $this->key = $key;

        return $this;
    }

    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function operation(MenuRouteData|MenuDialogData|MenuCopyData $operation): self
    {
        $this->operation = $operation;

        return $this;
    }

    public function disabledReason(string|Optional $reason): self
    {
        $this->disabledReason = $reason;

        return $this;
    }

    public function confirmation(MenuConfirmationData|Optional $confirmation): self
    {
        $this->confirmation = $confirmation;

        return $this;
    }

    public function icon(Icon|Optional $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    public function finish(): LayoutMenuItemData
    {
        if (! isset($this->key)) {
            throw MissingFields::forType(LayoutMenuItemData::class, 'key');
        }

        if (! isset($this->label)) {
            throw MissingFields::forType(LayoutMenuItemData::class, 'label');
        }

        if (! isset($this->operation)) {
            throw MissingFields::forType(LayoutMenuItemData::class, 'operation');
        }

        return LayoutMenuItemData::from([
            'key' => $this->key,
            'label' => $this->label,
            'operation' => $this->operation,
            'icon' => $this->icon,
            'disabledReason' => $this->disabledReason,
            'confirmation' => $this->confirmation,
        ]);
    }
}
