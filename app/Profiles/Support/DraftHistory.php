<?php

declare(strict_types=1);

namespace App\Profiles\Support;

use App\Profiles\Dtos\DraftReplacement;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\Models\ProfileDraft;
use App\Profiles\Models\ProfileDraftEdit;

final readonly class DraftHistory
{
    private const int EDIT_LIMIT = 25;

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

        $records = ProfileDraftEdit::findAfter($draft, $change->version, self::EDIT_LIMIT);
        $edits = $records->all();
        $versions = array_map(fn (ProfileDraftEdit $edit) => $edit->version, $edits);

        if ($versions !== range($change->version + 1, $draft->working_version)) {
            throw ProfileDraftRefused::changedText();
        }

        $edits = array_map(fn (ProfileDraftEdit $edit) => $edit->replacement, $edits);

        foreach (array_reverse($edits) as $edit) {
            $source = substr_replace($source, $edit->before, $edit->start, strlen($edit->after));
        }

        $rebased = $change;

        foreach ($edits as $edit) {
            $rebased->assertMatches($source);
            $incoming = DraftLines::touchedBy($source, $rebased);
            $committed = DraftLines::touchedBy($source, $edit);

            if ($committed->isBefore($incoming)) {
                $rebased = $rebased->shiftedBy(strlen($edit->after) - strlen($edit->before));
            } elseif (! $incoming->isBefore($committed)) {
                throw ProfileDraftRefused::changedText();
            }

            $source = substr_replace($source, $edit->after, $edit->start, strlen($edit->before));
        }

        $rebased->assertMatches($source);

        return $rebased;
    }
}
