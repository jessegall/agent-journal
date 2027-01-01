<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * A project's link learned which machine it is on, or what that machine is called now.
 */
final readonly class ProjectLinkMachineNoted extends ProjectLinkUpdated {}
