<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Contracts;

/**
 * A record users and agents may comment on. A record with text in versions also implements TextContent, so a comment
 * may point at an exact place in it; without it, comments are about the whole record.
 *
 * @deprecated
 */
interface Commentable {}
