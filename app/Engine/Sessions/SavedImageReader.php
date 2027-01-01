<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Domains\QueryLimit;
use App\Engine\Sessions\Models\AgentSession;

/**
 * Reads what the images of saved conversations were made of.
 */
final readonly class SavedImageReader
{
    /**
     * The selections whose images saved conversations run on that have no seal yet.
     *
     * @return list<string>
     */
    public function unsealedSelections(): array
    {
        $sessions = AgentSession::query()->onExtendedImage()->whereNull('driver_image->sealDigest')
            ->limit(QueryLimit::RECORD_LIMIT)
            ->get();

        $selections = [];

        foreach ($sessions as $session) {
            foreach ($session->driver_image as $image) {
                foreach ($image->selectionDigest as $selection) {
                    $selections[$selection] = $selection;
                }
            }
        }

        return array_values($selections);
    }
}
