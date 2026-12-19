<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\TextKeyMover;

/**
 * The texts of a picture.
 */
final class ImageTexts
{
    /**
     * The label of the button that saves it, and the line beside it.
     *
     * @return array{string, string}
     */
    public function labels(): array
    {
        return [__('shelves.image.save'), __('shelves.image.save_line')];
    }
}
