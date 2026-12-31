<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Http\Data\ElsewhereCardData;
use Illuminate\Container\Attributes\Config;

/**
 * The words of a chat that works outside your own terminal: a journal on a server names that server.
 */
final readonly class ElsewhereCard
{
    public function __construct(
        #[Config('journal.on_server')]
        private bool $isOnServer,
    ) {}

    /**
     * The card in the words that fit where the journal stands.
     */
    public function card(): ElsewhereCardData
    {
        if ($this->isOnServer) {
            return ElsewhereCardData::from([
                'label' => __('core.support.elsewhere_card.on_server_label'),
                'line' => __('core.support.elsewhere_card.on_server_line'),
            ]);
        }

        return ElsewhereCardData::from([
            'label' => __('core.support.elsewhere_card.elsewhere_label'),
            'line' => __('core.support.elsewhere_card.elsewhere_line'),
        ]);
    }
}
