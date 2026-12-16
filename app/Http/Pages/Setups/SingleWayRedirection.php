<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups;

use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use PhpOption\None;
use PhpOption\Option;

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
        private Option $primary,
        private Option $back,
        private bool $isBackVisit,
    ) {}

    /**
     * The address to go to; going back, the step's own back address; none when the step renders.
     *
     * @return Option<string>
     */
    public function address(): Option
    {
        $isOnlyWay = count($this->options) === 1 && $this->primary->isEmpty();

        if ($isOnlyWay === false) {
            return None::create();
        }

        if ($this->isBackVisit) {
            return $this->back->map($this->backAddress(...));
        }

        return Option::fromValue($this->options[0]->href);
    }

    /**
     * The address the Back button of a step has.
     */
    private function backAddress(string $href): string
    {
        return SetupActionData::back($href)->href ?? $href;
    }
}
