<?php

declare(strict_types=1);

namespace App\Http\Pages\Requests\Resolvers;

use App\CommandRules\CommandRuleRegistry;
use App\CommandRules\ProjectRules;
use App\Http\Pages\Requests\Partials\BundleApprovals;
use App\Models\CommandRules\ModuleRuleBundle;
use App\Processes\Data\BundleRowData;
use App\Values\RuleBundle;
use App\Web\Concerns\WithoutSlotInput;
use App\Web\Contracts\SlotReader;
use App\Web\Creation\SurfaceContext;
use App\Web\Declarations\ComponentSlot;

final readonly class BundleApprovalsReader implements SlotReader
{
    use WithoutSlotInput;

    public function __construct(private CommandRuleRegistry $rules, private ProjectRules $approved) {}

    public function read(SurfaceContext $context, ComponentSlot $slot): BundleApprovals
    {
        $activated = $this->approved->approvedBundles();

        $waiting = array_filter(
            $this->rules->bundles(),
            fn (RuleBundle $bundle) => ! array_any($activated, fn (ModuleRuleBundle $row) => $row->approves($bundle)),
        );

        return BundleApprovals::from([
            'key' => 'bundles',
            'props' => ['bundles' => array_values(array_map(BundleRowData::fromBundle(...), $waiting))],
        ]);
    }
}
