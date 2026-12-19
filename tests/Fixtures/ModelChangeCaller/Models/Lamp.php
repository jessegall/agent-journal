<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelChangeCaller\Models;

use App\Engine\Domains\DomainModel;
use Override;

final class Lamp extends DomainModel
{
    public static function create(): self
    {
        $lamp = new self();

        $lamp->save();

        return $lamp;
    }

    public function dim(): void
    {
        $this->save();
    }

    public function isDim(): bool
    {
        return true;
    }

    #[Override]
    public function asResource(): LampResource
    {
        return LampResource::from($this);
    }
}
