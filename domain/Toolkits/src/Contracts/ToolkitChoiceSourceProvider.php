<?php

declare(strict_types=1);

namespace Domain\Toolkits\Contracts;

/**
 * A domain that chooses entries of the catalogue for its records.
 */
interface ToolkitChoiceSourceProvider
{
    /**
     * The sources of what the domain has chosen.
     *
     * @return list<class-string<ToolkitChoiceSource>>
     */
    public function toolkitChoiceSources(): array;
}
