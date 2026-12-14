<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use Domain\Scripts\Data\SetScriptStoreValueData;
use PhpOption\Option;

/**
 * What a step of a run does to one store: set it to a value the run worked out from the value it read, or clear it.
 */
final readonly class StoreChange
{
    /**
     * @param  string  $name  the store's own name
     * @param  mixed  $value  the value the run set, worked out from the value it read
     * @param  mixed  $read  the value the run read before it set the store
     * @param  mixed  $start  the store's first value, which it holds while it keeps none
     * @param  bool  $isClear
     */
    public function __construct(
        public string $name,
        public mixed $value,
        public mixed $read,
        public mixed $start,
        public bool $isClear,
    ) {}

    /**
     * The store's new value, given what it keeps now; none kept stands for its first value.
     *
     * @param  Option<mixed>  $kept
     * @return SetScriptStoreValueData
     */
    public function dataAfter(Option $kept): SetScriptStoreValueData
    {
        $current = $kept->getOrElse($this->start);
        $value = $this->valueAfter($current);

        return SetScriptStoreValueData::from([
            'name' => $this->name,
            'value' => [
                'value' => $value,
            ],
        ]);
    }

    /**
     * The value the store holds after the step, given what it holds now: a number the run counted on from what it read
     * counts on from what the store holds now, so two runs at once both count.
     */
    private function valueAfter(mixed $current): mixed
    {
        $isCount = is_numeric($this->value) && is_numeric($this->read) && is_numeric($current);

        if ($isCount) {
            return $current + ($this->value - $this->read);
        }

        return $this->value;
    }
}
