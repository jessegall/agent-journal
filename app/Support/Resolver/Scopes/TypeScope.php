<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\Contracts\TypedSubject;
use App\Support\Resolver\ResolverContext;
use BackedEnum;

/**
 * Keeps the records of this type, an enum the subject names as its types.
 */
final readonly class TypeScope implements Scope
{
    public function __construct(public BackedEnum $type) {}

    public function subjectContract(): string
    {
        return TypedSubject::class;
    }

    public function restrict(JournalBuilder $query, string $subject, ResolverContext $context): void
    {
        /**
         * @var class-string<TypedSubject> $subject the catalogue has checked it implements the contract
         */
        $subject::restrictToType($query, $this->type);
    }
}
