<?php

declare(strict_types=1);

namespace App\Http\Components\Layout\Contracts;

use App\Http\Components\Component\Component;


/**
 * The project field of a creation dialog, offering the projects the viewer may create in.
 */
interface ProjectField
{
    /**
     * The field of a dialog whose record belongs to one project; none within a selection of one.
     *
     * @return list<Component>
     */
    public function forProject(): array;

    /**
     * The field of a dialog whose record may also be Global, which is offered after the projects.
     *
     * @return list<Component>
     */
    public function forProjectOrGlobal(): array;
}
