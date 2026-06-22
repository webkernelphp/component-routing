<?php

declare(strict_types=1);

namespace Webkernel\Component\Routing\Enums;

enum RouteSurface: string
{
    case Http = 'http';
    case Panel = 'panel';
    case Site = 'site';

    public function label(): string
    {
        return match ($this) {
            self::Http => 'HTTP',
            self::Panel => 'Panel',
            self::Site => 'Site',
        };
    }
}
