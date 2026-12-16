<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignUses\Domain\Shades\Readers;

use Tests\Fixtures\ForeignUses\Domain\Lamps\Commands\DimLampCommand;
use Tests\Fixtures\ForeignUses\Domain\Lamps\Data\LampData;
use Tests\Fixtures\ForeignUses\Domain\Lamps\Enums\LampStatus;
use Tests\Fixtures\ForeignUses\Domain\Lamps\Events\LampLit;
use Tests\Fixtures\ForeignUses\Domain\Lamps\Http\Requests\LampRequest;
use Tests\Fixtures\ForeignUses\Domain\Lamps\LampsApi;
use Tests\Fixtures\ForeignUses\Domain\Lamps\Models\Lamp;
use Tests\Fixtures\ForeignUses\Domain\Lamps\Support\WattReader;

final readonly class ShadeReader
{
    public function __construct(private LampsApi $lamps) {}

    public function wattOf(string $lampId): int
    {
        return new WattReader()->read($lampId);
    }

    public function isLit(Lamp $lamp): bool
    {
        return $lamp->status === LampStatus::Lit;
    }

    public function dimmed(string $lampId): object
    {
        return new DimLampCommand($lampId);
    }

    public function bulbCountOf(Lamp $lamp): int
    {
        return $lamp->bulbs()->count();
    }

    public function bulbsOf(Lamp $lamp): iterable
    {
        return $lamp->getBulbs();
    }

    /**
     * @return list<string>
     */
    public function bulbIdsOf(?Lamp $lamp): array
    {
        return $lamp?->bulbIds() ?? [];
    }

    public function bulbsOfRequested(LampRequest $request): iterable
    {
        $lamp = $request->record();

        return $lamp->getBulbs();
    }

    public function lampIdOf(LampRequest $request): string
    {
        return $request->recordId();
    }

    public function dataOf(LampLit $event): LampData
    {
        return $this->lamps->dataOf($event->lampId);
    }
}
