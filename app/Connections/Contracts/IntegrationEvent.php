<?php

declare(strict_types=1);

namespace App\Connections\Contracts;

use App\Contracts\Events\Event;

/**
 * A step of connecting a provider account or of a connected account's life; it carries ids and states only, never a
 * secret, token, code or provider answer.
 */
interface IntegrationEvent extends Event {}
