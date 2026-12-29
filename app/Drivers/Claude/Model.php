<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Drivers\Concerns\HasWorkLevel;
use App\Engine\Drivers\Concerns\KeyedByValue;
use App\Engine\Drivers\Contracts\DriverModel;
use Override;
use Spatie\TypeScriptTransformer\Attributes\Hidden;

/**
 * The models Claude runs, by the name that picks their newest version; the default first.
 */
#[Hidden]
enum Model: string implements DriverModel
{
    use ComparesSelf;
    use HasWorkLevel;
    use KeyedByValue;

    case Sonnet = 'sonnet';
    case Haiku = 'haiku';
    case Opus = 'opus';
    case Fable = 'fable';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function label(): string
    {
        return $this->name;
    }

    /**
     * {@inheritDoc}
     */
    private function providerKey(): string
    {
        return ClaudeAccountProvider::KEY;
    }

    /**
     * {@inheritDoc}
     */
    private function shippedLevel(): int
    {
        return match ($this) {
            self::Haiku, self::Sonnet => 1,
            self::Opus => 4,
            self::Fable => 5,
        };
    }

    /**
     * {@inheritDoc}
     */
    private function shippedReach(): int
    {
        return match ($this) {
            self::Haiku => 2,
            self::Sonnet => 4,
            self::Opus, self::Fable => 5,
        };
    }
}
