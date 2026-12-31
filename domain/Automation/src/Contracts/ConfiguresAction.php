<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Attributes\KeyedByName;
use App\Engine\Records\RecordReference;
use App\Http\Data\CreationFieldData;

/**
 * An action that fixes its own fields when saved.
 */
interface ConfiguresAction extends Action
{
    /**
     * The fields and choices a viewer can use in the form.
     *
     * @return list<CreationFieldData>
     */
    public function fields(): array;

    /**
     * The input names and whether each must have a value.
     *
     * @return array<string, bool>
     */
    #[KeyedByName('the name of each input')]
    public function inputFields(): array;

    /**
     * Validates the choices and fixes the values used later.
     *
     * @param  Actor  $actor
     * @param  RecordReference  $place
     * @param  array<string, string>  $input
     * @return array<string, string>
     */
    public function choose(Actor $actor, RecordReference $place, array $input): array;
}
