<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Bus\Contracts\CommandInput;
use App\Engine\Reflection\ReflectedParameter;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Override;
use Spatie\LaravelData\Data;

/**
 * What an agent sends for a command: the arguments of the tool, an id under the name of its record.
 */
final readonly class ToolCommandInput implements CommandInput
{
    private const string ID = 'Id';

    private const string IDS = 'Ids';

    public function __construct(private Request $request) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function valueFor(ReflectedParameter $parameter): mixed
    {
        $arguments = $this->request->all();

        return $arguments[self::argumentOf($parameter->name())] ?? null;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dataOf(string $class): Data
    {
        return $class::from($this->request);
    }

    /**
     * The argument that fills the constructor value: record for recordId, records for recordIds, and the same name for any
     * other.
     */
    public static function argumentOf(string $parameter): string
    {
        if (str_ends_with($parameter, self::IDS)) {
            return Str::plural(Str::chopEnd($parameter, self::IDS));
        }

        return Str::chopEnd($parameter, self::ID);
    }
}
