<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\CodeBlockData;
use App\Http\Data\PageActionData;
use Domain\Integrations\Models\IntegrationChange;
use Illuminate\Container\Container;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Exactly what a prepared change sends, what the service answered, and the buttons that decide it.
 */
#[TypeScript]
final class IntegrationChangeDecisionData extends JournalData
{
    /**
     * @param  CodeBlockData  $request
     * @param  Option<CodeBlockData>  $output
     * @param  string  $outputLabel
     * @param  Option<PageActionData>  $allow  none for anyone but the owner, and once it is decided
     * @param  Option<PageActionData>  $refuse  none when allow is
     * @param  string  $askedLine  who wants to send it
     */
    public function __construct(
        public readonly CodeBlockData $request,
        public readonly Option $output,
        public readonly string $outputLabel,
        public readonly Option $allow,
        public readonly Option $refuse,
        public readonly string $askedLine,
    ) {}

    /**
     * The change as the one who looks at it may decide it.
     */
    public static function fromIntegrationChange(IntegrationChange $integrationChange): self
    {
        $actions = IntegrationChangeActionsData::from($integrationChange)->actions;

        $address = $integrationChange->getAccount()->getDescribedService()->definition->destination;
        $names = Container::getInstance()->make(ActorNameReader::class);
        $key = "integration-change.{$integrationChange->id}";

        return self::from([
            'request' => CodeBlockData::of("{$key}#request", $integrationChange->request->toText($address)),
            'output' => $integrationChange->output->map(
                CodeBlockData::of("{$key}#output", ?),
            ),
            'outputLabel' => __('integrations.change.output'),
            'allow' => Option::fromArraysValue($actions, 0),
            'refuse' => Option::fromArraysValue($actions, 1),
            'askedLine' => __('integrations.change.asked_line', [
                'name' => $names->nameOf($integrationChange->actor_id),
            ]),
        ]);
    }
}
