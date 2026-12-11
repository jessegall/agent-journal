<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

/**
 * A record that says, as a notice, what an action on a page just did to it.
 */
interface ActionNotice
{
    /**
     * The notice shown after an action changed the record, such as Task 7: Working.
     */
    public function actionNotice(): string;
}
