<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Projects\Contracts\ProjectCheckoutContract;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One folder a plugin can work in, by the id of its checkout and what a user calls it.
 */
#[TypeScript]
final class PluginCheckoutData extends JournalData
{
    /**
     * @param  Option<string>  $id  none for the folder on a machine the project is linked to
     * @param  string  $label
     */
    public function __construct(public readonly Option $id, public readonly string $label) {}

    /**
     * The folder of a checkout.
     */
    public static function fromProjectCheckout(ProjectCheckoutContract $checkout): self
    {
        return self::from([
            'id' => $checkout->id,
            'label' => $checkout->label(),
        ]);
    }

    /**
     * The folder of the folder on a machine the project is linked to.
     */
    public static function fromLinkedFolder(): self
    {
        return self::from(['label' => __('plugins.checkout.linked_folder')]);
    }
}
