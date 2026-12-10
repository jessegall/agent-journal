<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Settings;

use App\Deprecated\Records\Models\SettingsRecord;
use App\Deprecated\Resolvers\Records\SettingsRecordResolver;
use App\Deprecated\Settings\Dtos\Support\SettingsOwnerSelection;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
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
