<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Revisions;

use App\Connections\Layout\LayoutBodyData;
use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Publication\PublicationPage;
use App\Http\Components\Text\Enums\BadgeTone;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Http\Pages\Page;
use Domain\Documents\Data\RevisionView;

/**
 * One revision of a document as a publication, read-only: its title, which revision of which document it is, marked
 * historical with a way to the current text when a later one exists, when it was saved, its abstract and its text
 * once; an empty text says so.
 */
final readonly class RevisionsShow extends Page
{
    private const string NO_TEXT = '_This revision has no text._';

    public function of(RevisionView $revision): LayoutTree
    {
        $metadata = [
            LayoutText::build()
                ->key('label')
                ->text("doc {$revision->documentNumber}, revision {$revision->number}")
                ->style(TextStyle::Code)
                ->finish(),
            LayoutText::build()
                ->asTime()
                ->key('saved')
                ->text('Saved')
                ->detail($revision->closedAt)
                ->finish(),
        ];

        if ($revision->isHistorical) {
            $metadata[] = LayoutText::build()
                ->asBadge()
                ->key('historical')
                ->text('Historical')
                ->tone(BadgeTone::Warn)
                ->finish();

            $current = LayoutActionData::build()->href("/documents/docs/{$revision->documentNumber}")->finish();

            $metadata[] = LayoutAction::build()
                ->key('current')
                ->label('Current text')
                ->action($current)
                ->finish();
        }

        return PublicationPage::build()
            ->title($revision->title)
            ->metadata($metadata)
            ->summary($revision->abstract)
            ->body(
                fn () => LayoutBodyData::fromMarkdown(trim($revision->body) === '' ? self::NO_TEXT : $revision->body),
            )
            ->tabs([])
            ->finish()->layout('');
    }
}
