<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\CommandData;
use Domain\Profiles\Enums\SelectionMode;
use Laravel\Mcp\Request;
use Override;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Optional;

/**
 * A Save of a profile's kits: the version of the selection it was made from, what it does, the kits chosen, each by its
 * key or as key@version, the fingerprint of the review its author saw, which an agent does not give, and the number of
 * the choice a restore applies again.
 */
final class SaveToolkitSelectionData extends CommandData
{
    /**
     * @param  int  $version
     * @param  SelectionMode  $mode
     * @param  list<string>  $chosen
     * @param  string|Optional  $preview
     * @param  int  $restoreVersion
     */
    public function __construct(
        #[Min(0)]
        public readonly int $version,
        public readonly SelectionMode $mode,
        #[Max(1000)]
        public readonly array $chosen = [],
        #[Present]
        public readonly string|Optional $preview = new Optional(),
        #[Min(0)]
        public readonly int $restoreVersion = 0,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  int  $version
     * @param  SelectionMode  $mode
     * @param  list<string>  $chosen
     * @param  string|Optional  $preview
     * @param  int  $restoreVersion
     * @return static
     */
    public static function new(
        int $version,
        SelectionMode $mode,
        array $chosen = [],
        string|Optional $preview = new Optional(),
        int $restoreVersion = 0,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * A Save of the kits an agent names, made from the version it read.
     */
    #[Override]
    public static function fromTool(Request $request): static
    {
        $toolkits = $request->array('toolkits');
        $chosen = array_values(array_map(strval(...), $toolkits));

        return self::validateAndCreate([
            'version' => $request->integer('version'),
            'mode' => SelectionMode::Save,
            'chosen' => $chosen,
        ]);
    }
}
