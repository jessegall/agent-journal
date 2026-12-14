<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

/**
 * A domain that adds a part to the preview of an agent's instructions, beside its own registrations.
 */
interface InstructionPreviewExtensionProvider
{
    /**
     * The parts the domain adds to every preview, in order.
     *
     * @return list<class-string<InstructionPreviewExtension>>
     */
    public function instructionPreviewExtensions(): array;
}
