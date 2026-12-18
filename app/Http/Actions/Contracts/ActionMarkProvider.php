<?php

declare(strict_types=1);

namespace App\Http\Actions\Contracts;

use App\Http\Actions\ActionDefinition;

/**
 * A domain that says how a conversation shows what its tools are called to do: one default line, and the tools that show
 * otherwise.
 */
interface ActionMarkProvider
{
    /**
     * The domain's lines: its default, and one for each group of tools that shows at another moment.
     *
     * @return list<ActionDefinition>
     */
    public function actionMarks(): array;
}
