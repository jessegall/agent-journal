<?php

declare(strict_types=1);

namespace Domain\Profiles\Instructions;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Instructions\InstructionComposer;
use App\Http\Data\CreationOptionData;
use Illuminate\Container\Container;

/**
 * What a profile's form offers about instructions: the placeholders a brief may hold and the pieces its agents may do
 * without.
 */
final class ProfileInstructionReader
{
    /**
     * Each placeholder a brief may hold, with what it stands for.
     *
     * @return list<CreationOptionData>
     */
    public static function placeholders(): array
    {
        $options = [];
        $descriptions = Container::getInstance()->make(InstructionComposer::class)->placeholderDescriptions();

        foreach ($descriptions as $key => $description) {
            $options[] = CreationOptionData::from(['value' => $key, 'label' => $description]);
        }

        return $options;
    }

    /**
     * Each piece of the journal's text the viewer gets that a profile may switch off.
     *
     * @return list<CreationOptionData>
     */
    public static function switchablePieces(): array
    {
        $viewer = Container::getInstance()->make(CurrentActor::class)->actor();
        $keys = Container::getInstance()->make(InstructionComposer::class)->switchableKeys($viewer);

        return array_map(static fn (string $key): CreationOptionData => CreationOptionData::from([
            'value' => $key,
            'label' => $key,
        ]), $keys);
    }
}
