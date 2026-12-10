<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Pages;

use App\Http\Data\ReaderFieldData;
use App\Http\Data\RecordReaderData;
use Domain\Skills\Http\Layouts\SkillsPageLayout;
use Domain\Skills\Models\Skill;
use Illuminate\Http\Request;
use PhpOption\Option;
use PhpOption\Some;

/**
 * One skill beside the list. Opening it changes nothing.
 */
final class SkillShowPage extends SkillsPageLayout
{
    private const string DESCRIPTION = 'Description';

    protected function selectedKey(Request $request): string|null
    {
        return $this->skillId($request);
    }

    protected function reader(Request $request): Option
    {
        $skill = $this->skills->findOrFail($this->skillId($request));
        $reader = RecordReaderData::from([
            'title' => "Skill {$skill->number}",
            'subtitle' => $skill->name,
            'fields' => $this->fieldsOf($skill),
            'body' => $skill->body,
        ]);

        return Some::create($reader);
    }

    /**
     * The skill's short values.
     *
     * @return list<ReaderFieldData>
     */
    private function fieldsOf(Skill $skill): array
    {
        return [
            ReaderFieldData::from(['label' => self::DESCRIPTION, 'value' => $skill->description]),
        ];
    }

    /**
     * The id of the skill in the address.
     */
    private function skillId(Request $request): string
    {
        return (string) $request->route('skill');
    }
}
