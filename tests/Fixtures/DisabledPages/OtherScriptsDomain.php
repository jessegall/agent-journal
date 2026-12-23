<?php

declare(strict_types=1);

namespace Tests\Fixtures\DisabledPages;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\DependencyDeclaration;
use Domain\Scripts\Http\Pages\ScriptsIndexPage;
use Domain\Scripts\ScriptsDomain;
use Override;
use Tests\Engine\Fixtures\CircleTestDomain;

/**
 * A package with a page of its own in the place of the journal's list of scripts.
 */
#[Registers(pages: [OtherScriptsPage::class], disables: [ScriptsIndexPage::class])]
final readonly class OtherScriptsDomain extends CircleTestDomain
{
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(required: [ScriptsDomain::class]);
    }
}
