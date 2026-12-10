<?php

declare(strict_types=1);

namespace App\Deprecated\Http;

/**
 * The scope a browser keeps a once-sent value in: the installation, the deployed build, the viewer, its authority and
 * the selected project. A value's key changes when its scope or its revision changes, so it is sent again.
 *
 * @deprecated
 */
final readonly class ScopeKey
{
    /**
     * @param  list<string>  $scope
     */
    public function __construct(private array $scope) {}

    /**
     * The key the browser keeps one field under for this scope and the field's revision.
     */
    public function for(string $field, mixed $revision): string
    {
        return $field.':'.hash('sha256', json_encode([$this->scope, $revision], JSON_THROW_ON_ERROR));
    }
}
