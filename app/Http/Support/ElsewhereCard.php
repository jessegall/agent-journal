<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Http\Data\ElsewhereCardData;

/**
 * The words of a chat that works outside your own terminal.
 */
final readonly class ElsewhereCard
{
    /**
     * The card with its words.
     */
    public function card(): ElsewhereCardData
    {
        return ElsewhereCardData::from([
            'label' => __('core.support.elsewhere_card.label'),
            'line' => __('core.support.elsewhere_card.line'),
        ]);
    }
}
