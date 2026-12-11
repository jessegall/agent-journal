<?php

declare(strict_types=1);

namespace Tests\Fixtures\CoreDomainModelNames;

/**
 * A core class that names the domain models ScriptEditorBinding and MessagePin in names of its own.
 */
final class CoreEditorPanel
{
    public function currentScriptEditorBinding(): string
    {
        return 'binding';
    }

    public function reader(MessagePinReader $pins): MessagePinReader
    {
        return $pins;
    }
}
