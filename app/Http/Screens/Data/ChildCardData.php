<?php

declare(strict_types=1);

namespace App\Http\Screens\Data;

use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use App\Enums\Icon;
use App\Http\Enums\CardPlace;
use App\Http\Screens\Attributes\ChildCard;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\CardObject;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A floating card as the bar of its page shows it: the name and the icon of its button, the address that opens it and the
 * component that draws it.
 */
#[TypeScript]
final class ChildCardData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  Icon  $icon
     * @param  string  $href
     * @param  PageComponentData  $component
     * @param  bool  $isInMenu  whether it opens from the menu of the page, with a button only while it is open or needs the viewer
     * @param  bool  $opensWithPage  whether the address of the page names it, so it is open from the start
     * @param  CardPlace  $place  where it opens
     * @param  string|Optional  $placeHref  the address that moves it to another place; left out where it always hangs under
     *                                      its button
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly Icon $icon,
        public readonly string $href,
        public readonly PageComponentData $component,
        public readonly bool $isInMenu,
        public readonly bool $opensWithPage,
        public readonly CardPlace $place = CardPlace::Button,
        public readonly string|Optional $placeHref = new Optional(),
    ) {}

    /**
     * The same card at the place its viewer chose, with the address that moves it.
     */
    public function placedAt(CardPlace $place, string $placeHref): self
    {
        return clone ($this, [
            'place' => $place,
            'placeHref' => $placeHref,
        ]);
    }

    /**
     * Whether the card opens as a tab of the panel beside its page.
     */
    public function isTab(): bool
    {
        return $this->place->is(CardPlace::Tabs);
    }

    /**
     * The card as a tab of the panel beside its page.
     */
    public function asTab(): ChildScreenTabData
    {
        return new ChildScreenTabData($this->key, $this->label, $this->icon, $this->href);
    }

    /**
     * The card of the class, for its parent's route values.
     *
     * @param  class-string<CardObject>  $class
     * @param  array<string, string>  $parameters
     * @param  Option<string>  $openKey  the key of the card the address names
     * @return self
     */
    public static function ofCard(string $class, array $parameters, Option $openKey = new None()): self
    {
        $card = Reflector::of($class)->attribute(ChildCard::class);

        return new self(
            $card->key,
            $card->label(),
            $card->icon,
            route($card->route, $parameters),
            PanelComponent::of($class),
            $card->isInMenu,
            opensWithPage: $openKey->select($card->key)->isDefined(),
        );
    }
}
