<?php

declare(strict_types=1);

namespace App\Profiles\Support;

use App\Profiles\Dtos\DraftReplacement;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\Models\ProfileDraft;
use App\Profiles\Models\ProfileDraftEdit;
use App\Resolvers\Profiles\ProfileDraftEditResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Attributes\Resolver;

final readonly class DraftHistory
{
    private const int EDIT_LIMIT = 25;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProfileDraftEditResolver $edit,

    ) {}

    public function translate(ProfileDraft $draft, DraftReplacement $change): DraftReplacement
    {
        $pending = $draft->working_version - $change->version;

        if ($change->version < 0 || $pending < 0 || $pending > self::EDIT_LIMIT) {
            throw ProfileDraftRefused::changedText();
        }

        $source = $draft->workingSource()->text;

        if ($pending === 0) {
            $change->assertMatches($source);

            return $change;
        }

        $edits = $this->editsSince($draft, $change);

        return $this->rebase($change, $source, $edits);
    }

    /** @return list<DraftReplacement> */
    private function editsSince(ProfileDraft $draft, DraftReplacement $change): array
    {
        $since = $change->version;

        $found = $this->edit->withScope(fn (JournalBuilder $query) => $this->after($query, $draft, $since))
            ->many()
            ->resolve();

        $edits = $found->all();
        $versions = array_map(fn (ProfileDraftEdit $edit) => $edit->version, $edits);

        if ($versions !== range($change->version + 1, $draft->working_version)) {
            throw ProfileDraftRefused::changedText();
        }

        return array_values(array_map(fn (ProfileDraftEdit $edit) => $edit->replacement, $edits));
    }

    /** @param list<DraftReplacement> $edits */
    private function rebase(DraftReplacement $change, string $source, array $edits): DraftReplacement
    {
        foreach (array_reverse($edits) as $edit) {
            $length = strlen($edit->after);
            $source = substr_replace($source, $edit->before, $edit->start, $length);
        }

        $rebased = $change;

        foreach ($edits as $edit) {
            $rebased->assertMatches($source);
            $incoming = DraftLineReader::touchedBy($source, $rebased);
            $committed = DraftLineReader::touchedBy($source, $edit);

            if ($committed->isBefore($incoming)) {
                $rebased = $rebased->shiftedBy(strlen($edit->after) - strlen($edit->before));
            } elseif (! $incoming->isBefore($committed)) {
                throw ProfileDraftRefused::changedText();
            }

            $length = strlen($edit->before);
            $source = substr_replace($source, $edit->after, $edit->start, $length);
        }

        $rebased->assertMatches($source);

        return $rebased;
    }

    /**
     * @param  JournalBuilder<ProfileDraftEdit>  $query
     */
    private function after(JournalBuilder $query, ProfileDraft $draft, int $version): void
    {
        $query->afterVersion($draft, $version)->limit(self::EDIT_LIMIT);
    }
}
