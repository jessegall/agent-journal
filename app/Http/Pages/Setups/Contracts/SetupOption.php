<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Contracts;

use App\Http\Data\PageActionData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use PhpOption\Option;

/**
 * One way to connect a project: the card the setup shows for it.
 */
interface SetupOption
{
    /**
     * The card, with the address it goes to.
     */
    public function option(): SetupOptionData;

    /**
     * The card in the add project dialog, with the address of the way's first step there.
     */
    public function dialogOption(): SetupOptionData;

    /**
     * The button New chat shows to connect a project this way; none when New chat offers the way already.
     *
     * @return Option<PageActionData>
     */
    public function newChatAction(): Option;
}
