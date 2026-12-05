<?php

namespace Tests\Fixtures\ChildPages;

final class NoteTargetRequest extends TargetFormRequest
{
    public function targetNoteId(): string
    {
        return $this->target();
    }

    public function targetId(): string
    {
        return $this->target();
    }

    public function targetSkillKey(): SkillKey
    {
        return SkillKey::fromString($this->target());
    }
}
