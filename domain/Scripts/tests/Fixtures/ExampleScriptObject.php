<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Fixtures;

use Domain\Scripts\Attributes\ScriptMember;
use Domain\Scripts\Attributes\ScriptObject;
use Domain\Scripts\Dtos\ScriptContext;

#[ScriptObject('example')]
final class ExampleScriptObject
{
    #[ScriptMember(read: 'workspace.status', name: 'selected')]
    public bool $isSelected { get => $this->context->trigger === 'selected'; }

    public function __construct(private readonly ScriptContext $context) {}
}
