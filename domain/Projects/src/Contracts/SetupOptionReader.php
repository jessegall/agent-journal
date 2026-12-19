<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Http\Data\CreationOptionData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use Domain\Projects;
use Illuminate\Container\Attributes\Bind;

/**
 * Reads the ways to connect a project from every domain that offers one, in the order the domains are enabled.
 */
#[Bind(Projects\SetupOptionReader::class)]
interface SetupOptionReader
{
    /**
     * The card of every way in the setup.
     *
     * @return list<SetupOptionData>
     */
    public function options(): array;

    /**
     * The card of every way in the add project dialog.
     *
     * @return list<SetupOptionData>
     */
    public function dialogOptions(): array;

    /**
     * The items a list of projects to start in ends with, from each way it does not offer already.
     *
     * @return list<CreationOptionData>
     */
    public function projectListOptions(): array;
}
