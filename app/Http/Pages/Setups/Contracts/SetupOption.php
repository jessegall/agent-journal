<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Contracts;

use App\Engine\Options\Option;
use App\Http\Data\ProjectChoiceData;
use App\Http\Pages\Setups\Data\SetupOptionData;

/**
 * One way to connect a project: the card the setup shows for it.
 */
interface SetupOption
{
    /**
     * Whether the way can be offered now, such as when the service it connects to is available.
     */
    public function isOffered(): bool;

    /**
     * The card, with the address it goes to.
     */
    public function option(): SetupOptionData;

    /**
     * The card in the add project dialog, with the address of the way's first step there.
     */
    public function dialogOption(): SetupOptionData;

    /**
     * The item a list of projects to start in ends with to connect a project this way; none when the list offers the
     * way already.
     *
     * @return Option<ProjectChoiceData>
     */
    public function projectListChoice(): Option;
}
