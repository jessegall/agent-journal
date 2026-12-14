<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

/**
 * What a run does to a store at a step: a value it sets, or a clear.
 */
interface StoreEdit
{
    /**
     * The name the script calls the store.
     */
    public function storeName(): string;

    /**
     * The store values after the step, from the values before it and each store's first value.
     *
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $starts
     * @return array<string, mixed>
     */
    public function valuesAfter(array $current, array $starts): array;

    /**
     * What the step does to the store, given the value the store held before the step.
     */
    public function changeOf(KeptValue $kept, mixed $read): StoreChange;

    /**
     * The words for what the step did, such as SET reviews.
     */
    public function action(): string;
}
