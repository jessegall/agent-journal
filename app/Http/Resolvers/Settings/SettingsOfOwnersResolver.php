<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Settings;

use App\Records\Models\SettingsRecord;
use App\Resolvers\Records\SettingsRecordResolver;
use App\Settings\Dtos\Support\SettingsOwnerSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The stored settings of these owners, one record each at most.
 *
 * @extends AbstractResolver<Collection<int, SettingsRecord>>
 */
final class SettingsOfOwnersResolver extends AbstractResolver
{
    /**
     * @param  SettingsRecordResolver<Collection<int, SettingsRecord>>  $records
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly SettingsRecordResolver $records,

        // ----------[ Dependencies ]----------

        private readonly SettingsOwnerSelection $page,

    ) {}

    /**
     * The resolver of the owners' settings.
     *
     * @param  list<string>  $owners
     */
    public static function of(array $owners): self
    {
        $selection = new SettingsOwnerSelection($owners);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Collection<int, SettingsRecord>
     */
    protected function resolveValue(): Collection
    {
        return $this->records->ofOwners($this->page->owners)->resolve();
    }
}
