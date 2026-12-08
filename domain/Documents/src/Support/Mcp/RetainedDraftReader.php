<?php

declare(strict_types=1);

namespace Domain\Documents\Support\Mcp;

use App\Agents\Enums\AccessType;
use Domain\Documents\Dtos\RetainedDraftAddress;
use Domain\Documents\Dtos\RetainedDraftView;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\RetainedDraft;
use Domain\Documents\Resolvers\DocumentResolver;
use Illuminate\Contracts\Auth\Access\Gate;
use PhpOption\None;
use PhpOption\Option;

/**
 * Reads a draft the journal kept for recovery, as the retained draft tool shows it.
 */
final readonly class RetainedDraftReader
{
    public function __construct(private Gate $gate) {}

    /**
     * The retained draft as recovery reads it, when the caller may recover it; none when there is no such draft or the
     * caller may not.
     *
     * @return Option<RetainedDraftView>
     */
    public function readable(RetainedDraftAddress $address): Option
    {
        $isAllowed = $this->gate->allows(AccessType::RecoverDrafts->ability(), [Document::class, $address]);

        if (! $isAllowed) {
            return None::create();
        }

        $document = DocumentResolver::one($address->documentId)->resolve();

        return $document->retainedDraftOf($address->draftId)->map(self::viewOf(...));
    }

    private static function viewOf(RetainedDraft $draft): RetainedDraftView
    {
        return $draft->view;
    }
}
