<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\ReaderStateData;
use Domain\Toolkits\Contracts\ToolkitImageContract;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An image a profile can pick, with where its build stands, or the bare agent image, with a line on what it is.
 */
#[TypeScript]
final class ProfileImageChoiceData extends JournalData
{
    /**
     * @param  string  $value  blank for the bare agent image
     * @param  string  $label
     * @param  Option<string>  $line
     * @param  Option<ReaderStateData>  $state
     */
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly Option $line,
        public readonly Option $state,
    ) {}

    /**
     * The choice of a named image.
     */
    public static function fromImage(ToolkitImageContract $image): self
    {
        $state = ReaderStateData::from([
            'label' => $image->status->label(),
            'tone' => $image->status->tone(),
        ]);

        return self::from([
            'value' => $image->id,
            'label' => $image->name,
            'state' => $state,
        ]);
    }

    /**
     * The choice that leaves the agents on the bare agent image.
     */
    public static function bare(): self
    {
        return self::from([
            'value' => '',
            'label' => __('profiles.image.base'),
            'line' => __('profiles.image.no_toolkits'),
        ]);
    }
}
