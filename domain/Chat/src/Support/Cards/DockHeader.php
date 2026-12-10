<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Cards;

use App\Http\Navigation\Enums\Icon;
use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Enums\CardWidth;
use Domain\Chat\Exceptions\DockCardInvalid;

/**
 * The bar every docked card shows above its elements: the icon of its kind, its title, which is also its accessible
 * name, where it stands when it has a state, small facts on a line under the title, such as how long it ran, and how
 * wide its line runs in the chat.
 *
 * @deprecated
 */
final readonly class DockHeader
{
    /**
     * @param  list<DockElement>  $details
     *
     * @throws DockCardInvalid
     */
    public function __construct(
        public string $title,
        public Icon $icon,
        public StateLabel|null $state = null,
        public array $details = [],
        public CardWidth $width = CardWidth::Fitted,
        public string $value = '',
    ) {
        if ($this->hasBlankTitle($title)) {
            throw DockCardInvalid::blankName();
        }

        $keys = array_map(fn (DockElement $detail) => $detail->key(), $details);

        $unique = array_unique($keys);
        $repeatedKeys = array_diff_assoc($keys, $unique);

        foreach ($repeatedKeys as $repeated) {
            throw DockCardInvalid::repeatedKey($repeated);
        }
    }

    private function hasBlankTitle(string $title): bool
    {
        return trim($title) === '';
    }
}
