<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Records\Dtos\Support\IdSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Documents\Models\TextUpload;
use PhpOption\Option;

/**
 * The unexpired upload of this id, locked for a change; none when it is missing or expired.
 *
 * @extends AbstractResolver<Option<TextUpload>>
 */
final class LockedUploadResolver extends AbstractResolver
{
    /**
     * @param  TextUploadResolver<Option<TextUpload>>  $upload
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind('id'), Lock, Scoped(TextUploadResolver::UNEXPIRED)]
        private readonly TextUploadResolver $upload,

    ) {}

    /**
     * The resolver of the unexpired upload of this id.
     */
    public static function withId(string $id): self
    {
        $selection = new IdSelection($id);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<TextUpload>
     */
    protected function resolveValue(): Option
    {
        return $this->upload->resolve();
    }
}
