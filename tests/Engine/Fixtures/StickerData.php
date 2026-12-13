<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Optional;

/**
 * What every sticker has; the base of the Data a box takes its label from.
 */
abstract class StickerData extends JournalData
{
    public string|Optional $colour = 'red';
}
