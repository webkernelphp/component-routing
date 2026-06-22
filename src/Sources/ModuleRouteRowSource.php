<?php

declare(strict_types=1);

namespace Webkernel\Component\Routing\Sources;

use Webkernel\Component\Routing\Http\ModuleRouteDeclaration;
use Webkernel\Component\Routing\Http\ModuleRouteRegistry;
use Webkernel\Component\Routing\Http\ModuleRouteResolver;
use Webkernel\EloquentExtension\Sources\RowSource;

final readonly class ModuleRouteRowSource implements RowSource
{
    public function __construct(
        private ModuleRouteRegistry $registry,
        private ModuleRouteResolver $resolver,
    ) {}

    /**
     * @return list<array<string, string>>
     */
    public function rows(): array
    {
        return array_map(
            fn (ModuleRouteDeclaration $declaration): array => [
                'id' => $declaration->id(),
                'surface' => $declaration->surface->value,
                'module' => $declaration->module,
                'key' => $declaration->key,
                'method' => $declaration->method,
                'label' => $declaration->label,
                'default_path' => $declaration->defaultPath,
                'path' => ModuleRouteRegistry::normalizePath(
                    ltrim($this->resolver->path($declaration->module, $declaration->key), '/'),
                ),
            ],
            $this->registry->all(),
        );
    }

    public function cacheReferencePath(): string
    {
        return function_exists('webkernel_platform_path')
            ? webkernel_platform_path('platform.json')
            : 'platform.json';
    }
}
