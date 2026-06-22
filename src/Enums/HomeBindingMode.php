<?php

declare(strict_types=1);

namespace Webkernel\Component\Routing\Enums;

enum HomeBindingMode: string
{
    case Assign = 'assign';
    case Redirect = 'redirect';

    public function label(): string
    {
        return match ($this) {
            self::Assign => 'Assign at GET /',
            self::Redirect => 'Redirect from GET /',
        };
    }

    public function edgeLabel(): string
    {
        return match ($this) {
            self::Assign => 'serves',
            self::Redirect => 'redirects',
        };
    }
}
