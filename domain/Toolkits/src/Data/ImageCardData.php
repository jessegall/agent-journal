<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\ReaderStateData;
use Domain\Toolkits\Dto\NamedImage;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The image of one profile as a small card: the toolkits stacked on its base, its state and the way to it.
 */
#[TypeScript]
final class ImageCardData extends JournalData
{
    /**
     * @param  string  $profileId
     * @param  string  $name
     * @param  string  $href
     * @param  ReaderStateData  $state
     * @param  list<string>  $toolkits  their names, the top of the stack first
     * @param  string  $bareLine  what stands in their place when there are none
     * @param  string  $baseLine
     * @param  string  $description  the whole card in one line, for who does not see it
     */
    public function __construct(
        #[Ulid]
        public readonly string $profileId,
        public readonly string $name,
        public readonly string $href,
        public readonly ReaderStateData $state,
        public readonly array $toolkits,
        public readonly string $bareLine,
        public readonly string $baseLine,
        public readonly string $description,
    ) {}

    /**
     * The card of the image of a profile.
     */
    public static function fromNamedImage(NamedImage $named): self
    {
        $state = $named->image->state();

        return self::from([
            'profileId' => $named->profileId,
            'name' => $named->name,
            'href' => $named->href,
            'state' => $state,
            'toolkits' => $named->image->toolkitNames(),
            'bareLine' => __('toolkits.images.bare'),
            'baseLine' => __('toolkits.images.base'),
            'description' => __('toolkits.images.description', [
                'name' => $named->name,
                'toolkits' => $named->image->stackLine(),
                'state' => $state->label,
            ]),
        ]);
    }
}
