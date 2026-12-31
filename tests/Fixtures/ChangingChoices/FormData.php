<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChangingChoices;

final class FormData
{
    /**
     * @param  list<ChoiceData>  $choices
     */
    public function __construct(public readonly array $choices) {}
}
