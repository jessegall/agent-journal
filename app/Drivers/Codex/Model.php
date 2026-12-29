<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Drivers\Concerns\HasWorkLevel;
use App\Engine\Drivers\Concerns\KeyedByValue;
use App\Engine\Drivers\Contracts\DriverModel;
use Illuminate\Support\Str;
use Override;
use Spatie\TypeScriptTransformer\Attributes\Hidden;

/**
 * The models of the Codex that ships with the journal, by their full names, as Codex has no name that picks the newest
 * version; the default first. A newer Codex lists its own: ModelReader.
 */
#[Hidden]
enum Model: string implements DriverModel
{
    use ComparesSelf;
    use HasWorkLevel;
    use KeyedByValue;

    case Sol = 'gpt-6.2-sol';
    case Luna = 'gpt-6-luna';
    case Terra = 'gpt-6.1-terra';
    case Astra = 'gpt-6.3-astra';

    /**
     * The model's own name with its version, such as Sol 6.2.
     */
    #[Override]
    public function label(): string
    {
        $version = Str::between($this->value, '-', '-');

        return "{$this->name} {$version}";
    }

    /**
     * {@inheritDoc}
     */
    private function providerKey(): string
    {
        return CodexAccountProvider::KEY;
    }

    /**
     * {@inheritDoc}
     */
    private function shippedLevel(): int
    {
        return match ($this) {
            self::Luna, self::Terra => 1,
            self::Sol => 4,
            self::Astra => 5,
        };
    }

    /**
     * {@inheritDoc}
     */
    private function shippedReach(): int
    {
        return match ($this) {
            self::Luna => 2,
            self::Terra => 4,
            self::Sol, self::Astra => 5,
        };
    }
}
