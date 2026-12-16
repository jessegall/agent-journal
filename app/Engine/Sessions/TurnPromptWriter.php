<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Drivers\DriverStartOptions;

/**
 * Writes the prompt a turn sends its program: for a turn on an image, a first line naming the checked programs it
 * offers, sorted, or saying it offers none.
 */
final readonly class TurnPromptWriter
{
    /**
     * The prompt with its programs line in front of it; the prompt as it came for a turn on no image.
     */
    public function promptFor(DriverStartOptions $start, string $prompt): string
    {
        foreach ($start->programImage as $image) {
            $names = $image->programs;

            sort($names);

            $line = self::lineOf($names);

            return $line.PHP_EOL.PHP_EOL.$prompt;
        }

        return $prompt;
    }

    /**
     * The line that names the programs, or says there are none.
     *
     * @param  list<string>  $names
     * @return string
     */
    private static function lineOf(array $names): string
    {
        if ($names === []) {
            return __('core.programs.none');
        }

        return __('core.programs.available', ['names' => implode(', ', $names)]);
    }
}
