<?php

declare(strict_types=1);

namespace Tests\Casts;

use App\Casts\ExtensionIconTransformer;
use App\Engine\Data\ExtensionIcon;
use App\Http\Data\ListPageItemData;
use Extension\TestLibrary\Loans\LoansDomain;
use Extension\TestLibrary\Shelves\ShelvesDomain;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ExtensionIconTransformer::class)]
final class ExtensionIconTransformerTest extends EngineTestCase
{
    #[TestWith(['test-library:shelf', 'test-library:shelf'])]
    #[TestWith(['test-library-shelves:shelf', 'records'])]
    #[TestWith(['ticket-board:goal', 'records'])]
    public function test_an_icon_is_drawn_while_a_domain_of_its_extension_runs(string $icon, string $drawn): void
    {
        $item = ListPageItemData::of('1', 'Atlas', new ExtensionIcon($icon), '/shelves');

        $this->assertSame($drawn, $item->toArray()['icon']);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [ShelvesDomain::class, LoansDomain::class];
    }
}
