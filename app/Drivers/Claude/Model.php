<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Engine\Domains\Concerns\ComparesSelf;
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
}
