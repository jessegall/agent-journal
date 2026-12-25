<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignUses\Domain\Shades\Http;

use Tests\Fixtures\ForeignUses\Domain\Lamps\Commands\DimLampCommand;
use Tests\Fixtures\ForeignUses\Domain\Lamps\Http\Menus\LampMenu;
use Tests\Fixtures\ForeignUses\Domain\Lamps\Http\Requests\LampRequest;

/**
 * The menu of a shade, which names a command and the menu of a lamp as an address, and runs a command itself.
 */
final readonly class ShadeMenu
{
    public const string BESIDE = LampMenu::KEY;

    public function __construct(private LampRequest $request) {}

    /**
     * @return list<string>
     */
    public function actions(): array
    {
        return [
            DimLampCommand::class,
            LampMenu::reference($this->request->place()),
        ];
    }

    public function dim(): object
    {
        return DimLampCommand::from(['lampId' => $this->request->recordId()]);
    }
}
