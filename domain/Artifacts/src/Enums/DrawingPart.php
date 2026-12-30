<?php

declare(strict_types=1);

namespace Domain\Artifacts\Enums;

/**
 * Which part of a component's preview a frame shows.
 */
enum DrawingPart: string
{
    /**
     * Only the drawing, without the words around it.
     */
    case Drawing = 'drawing';

    /**
     * Everything of one theme: its drawings with their captions.
     */
    case Pane = 'pane';
}
