<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Toolkits\Http\ImageProposalCard;
use Domain\Toolkits\Tests\Support\ProposesImageTools;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ImageProposalCard::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ImageProposalCardTest extends EngineTestCase
{
    use ProposesImageTools;
    use UsesTestCatalogues;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
    }

    public function test_the_card_shows_the_lines_to_a_user_and_offers_no_approval_once_the_image_changed(): void
    {
        $user = $this->actor();
        $image = $this->createImage('Web tools');
        $proposal = $this->propose($this->agentActor(), $image);
        $card = $this->app->make(ImageProposalCard::class);

        $this->actingAs($user);
        $this->current()->actAs($user);

        $waiting = $card->cardsOf([$proposal->id])[$proposal->id];

        $this->assertSame(RecordCardStatus::Waiting, $waiting->status);
        $this->assertSame(self::LINES, $waiting->proposal->lines->code);
        $this->assertTrue($waiting->proposal->approve->isDefined());
        $this->assertTrue($waiting->proposal->decline->isDefined());

        $this->importCatalogue('two-steps');
        $this->changeToolkits($image, ['demo-kit']);

        $outdated = $card->cardsOf([$proposal->id])[$proposal->id];

        $this->assertTrue($outdated->proposal->approve->isEmpty());
        $this->assertTrue($outdated->proposal->note->isDefined());
    }
}
