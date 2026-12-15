<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\RecordCards\RecordCardReader;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Http\ProjectCheckoutCard;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Tests\Support\SeedsStorage;
use PhpOption\None;

#[Tests(ProjectCheckoutCard::class)]
final class ProjectCheckoutCardTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_a_copy_that_failed_says_why_on_its_card(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $data = CreateProjectCheckoutData::from(['mode' => FolderMode::SeparateCopy]);
        $created = $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data, None::create()));
        $checkout = $project->getCheckout($created->id);

        $this->agentsDocker()->exitCode = 4;

        $job = new PrepareProjectCheckout($project->id, $checkout->operation_id);

        $job->handle($this->app->make(CommandBus::class));

        $reference = RecordReference::to(ProjectCheckout::class, $checkout->id);
        $card = $this->domain(RecordCardReader::class)->cardsOf([$reference])[$reference->toText()];

        $this->assertSame(ProjectRefused::emptyRepository()->getMessage(), $card->title);
    }
}
