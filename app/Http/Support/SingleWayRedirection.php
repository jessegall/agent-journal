<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Pages\Setups\Data\SetupOptionData;

/**
 * The address a setup step goes to at once when its only way on is one card with an address and it has no button.
 */
final readonly class SingleWayRedirection
{
    /**
     * @param  list<SetupOptionData>  $options
     * @param  Option<SetupActionData>  $primary
     * @param  Option<string>  $back
     * @param  bool  $isBackVisit
     */
    public function __construct(
        private array $options,
        private bool $isBackVisit,
        private Option $primary = new None(),
        private Option $back = new None(),
    ) {}

    /**
     * The address to go to; going back, the step's own back address; none when the step renders.
     *
     * @return Option<string>
     */
    public function address(): Option
    {
        if ($this->isOnlyWay() === false) {
            return None::create();
        }

        if ($this->isBackVisit) {
            return $this->back->map($this->backAddress(...));
        }

        return $this->options[0]->href;
    }

    /**
     * Whether there is one option and no action beside it.
     */
    private function isOnlyWay(): bool
    {
        return count($this->options) === 1 && $this->primary->isEmpty();
    }

    /**
     * The address the Back button of a step has.
     */
    private function backAddress(string $href): string
    {
        return SetupActionData::back($href)->href->getOrElse($href);
    }
}
