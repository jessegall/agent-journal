<?php

declare(strict_types=1);

namespace Domain\Toolkits\Contracts;

use App\Engine\Domains\Contracts\DomainApi;
use Domain\Toolkits;
use Domain\Toolkits\Data\ToolkitEntryListItemData;
use Domain\Toolkits\Data\ToolkitManifestData;
use Domain\Toolkits\Dto\ToolkitImage;
use Illuminate\Container\Attributes\Bind;

/**
 * The images a choice of toolkits makes, as other domains reach them.
 */
#[Bind(Toolkits\ToolkitsApi::class)]
interface ToolkitsApi extends DomainApi
{
    /**
     * The image of the toolkits of each list of pins, under the list's key, with the newest build of the applied digest
     * under that key; a list without pins gives the base every image stands on.
     *
     * @template TKey of array-key
     *
     * @param  array<TKey, list<string>>  $pins
     * @param  array<TKey, string>  $appliedDigests
     * @return array<TKey, ToolkitImage>
     */
    public function imagesOf(array $pins, array $appliedDigests = []): array;

    /**
     * The frozen manifest of a new choice of toolkits, each named by key or as key@version, among those not archived,
     * with the newest version of every key it reaches.
     *
     * @param  list<string>  $chosen
     * @return ToolkitManifestData
     */
    public function manifestOf(array $chosen): ToolkitManifestData;

    /**
     * Every toolkit that can be chosen, by name, as an item of a list.
     *
     * @return list<ToolkitEntryListItemData>
     */
    public function catalogue(): array;

    /**
     * Makes or finds the build of the toolkits for the provider's target, and queues a new one.
     *
     * @param  list<string>  $pins
     * @param  string  $providerKey
     */
    public function requestBuild(array $pins, string $providerKey): void;
}
