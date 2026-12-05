<?php

declare(strict_types=1);

namespace App\Settings\Contracts;

use App\Settings\Data\StringChoiceOptionData;

/**
 * The options of a choice setting, whatever its keys are.
 */
interface ChoiceConstraints extends CatalogueConstraints
{
    /**
     * Each option as a form sends it back: its key as text, with its label.
     *
     * @return list<StringChoiceOptionData>
     */
    public function formOptions(): array;
}
