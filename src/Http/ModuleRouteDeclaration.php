<?php

declare(strict_types=1);

namespace Webkernel\Component\Routing\Http;

use Webkernel\Component\Routing\Enums\RouteSurface;

final readonly class ModuleRouteDeclaration
{
    public function __construct(
        public string $module,
        public string $key,
        public string $defaultPath,
        public string $label,
        public string $method,
        public RouteSurface $surface,
    ) {}

    public function id(): string
    {
        return "{$this->module}.{$this->key}";
    }
}
