<?php

declare(strict_types=1);

namespace App\Http\Pages\Requests\Resolvers;

use App\Http\Pages\Requests\Partials\Rules;
use App\Models\CommandRules\ClassificationRule;
use App\Processes\Data\ClassificationRuleRowData;
use App\Web\Concerns\WithoutSlotInput;
use App\Web\Contracts\SlotReader;
use App\Web\Creation\SurfaceContext;
use App\Web\Declarations\ComponentSlot;

final class RulesReader implements SlotReader
{
    use WithoutSlotInput;

    public function read(SurfaceContext $context, ComponentSlot $slot): Rules
    {
        $rows = ClassificationRule::query()->limit(200)->get()->map(ClassificationRuleRowData::fromRule(...));

        return Rules::from(['key' => 'rules', 'rows' => $rows->values()->all()]);
    }
}
