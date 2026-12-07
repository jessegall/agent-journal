<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Fixtures;

use Domain\Scripts\Attributes\ScriptMember;
use Domain\Scripts\Attributes\ScriptObject;
use Domain\Scripts\Dtos\ScriptContext;

#[ScriptObject('invalid')]
final readonly class InvalidScriptObject
{
    public function __construct(
        public ScriptContext $context,
        #[ScriptMember(read: 'workspace.status', name: 'status')]
        public string $status = '',
    ) {}
}
