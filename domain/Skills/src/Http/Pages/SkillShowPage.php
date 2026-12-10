<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Pages;

use Domain\Skills\Http\Layouts\SkillsPageLayout;
use Illuminate\Http\Request;

/**
 * One skill beside the list. Opening it changes nothing.
 */
final class SkillShowPage extends SkillsPageLayout
{
    protected function selectedKey(Request $request): string|null
    {
        return $this->skillId($request);
    }

    protected function props(Request $request): array
    {
        $skill = $this->skills->findOrFail($this->skillId($request));

        return ['target' => $skill->asResource()];
    }

    /**
     * The id of the skill in the address.
     */
    private function skillId(Request $request): string
    {
        return (string) $request->route('skill');
    }
}
