<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\SequenceRuns;

use App\Web\Creation\SurfaceContext;
use Domain\Sequences\Http\Pages\SequenceRuns\Index as SequenceRunsPageData;

use App\Actors\Exceptions\CrossOwnerReadRefused;
use App\Exceptions\InvalidActorText;
use App\Reads\PageFormRequests;
use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Contracts\ContextPageBuilder;
use Domain\Sequences\Http\Pages\SequenceRuns\SequenceRunsIndex;
use Domain\Sequences\Http\Requests\SequenceRunsRequest;
use Domain\Sequences\Resolvers\Support\SequenceRunReader;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The runs list: the chosen actor's runs, or the first actor's when none was chosen; a caller who may not read every
 * owner's runs finds no such page.
 */
final readonly class IndexBuilder implements ContextPageBuilder
{
    public function __construct(
        private PageFormRequests $requests,
        private SequenceRunReader $runs,
        private SequenceRunsIndex $page,
    ) {}

    public function build(SurfaceContext $context): SequenceRunsPageData
    {
        $visit = $context->visit();

        return SequenceRunsPageData::build()->shown($this->content($visit))->finish();
    }

    private function content(Request $visit): DeclaredLayoutData
    {
        $input = $this->requests->forVisit(SequenceRunsRequest::class, $visit);

        try {
            $followers = $this->runs->followers();

            if ($followers === [] && ! $input->hasFollower()) {
                return $this->page->none();
            }

            $follower = $input->hasFollower() ? $input->follower() : $followers[0];

            return $this->page->of($followers, $follower, $this->runs->runsOf($follower, $input->pageNumber()));
        } catch (CrossOwnerReadRefused|InvalidActorText $refused) {
            throw new NotFoundHttpException(previous: $refused);
        }
    }
}
