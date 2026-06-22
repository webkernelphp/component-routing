<?php

declare(strict_types=1);

namespace Webkernel\Component\Routing\Http;

use Webkernel\Component\Routing\Enums\RouteSurface;

final class ModuleRouteRegistry
{
    /** @var array<string, array<string, ModuleRouteDeclaration>> */
    private array $routes = [];

    public function discover(string $module, string $key, string $method = 'GET'): void
    {
        $method = strtoupper($method);
        $existing = $this->routes[$module][$key] ?? null;

        if ($existing !== null) {
            return;
        }

        $this->routes[$module][$key] = new ModuleRouteDeclaration(
            module: $module,
            key: $key,
            defaultPath: self::defaultPathFromKey($key),
            label: self::labelFrom($module, $key),
            method: $method,
            surface: RouteSurface::Http,
        );
    }

    public function declaration(string $module, string $key): ?ModuleRouteDeclaration
    {
        return $this->routes[$module][$key] ?? null;
    }

    /**
     * @return list<ModuleRouteDeclaration>
     */
    public function all(): array
    {
        $declarations = [];

        foreach ($this->routes as $moduleRoutes) {
            foreach ($moduleRoutes as $declaration) {
                $declarations[] = $declaration;
            }
        }

        return $declarations;
    }

    public static function normalizePath(string $path): string
    {
        return trim($path, '/');
    }

    public static function defaultPathFromKey(string $key): string
    {
        return self::normalizePath(str_replace('.', '/', $key));
    }

    public static function labelFrom(string $module, string $key): string
    {
        return $module . ' / ' . str_replace('.', ' / ', $key);
    }
}
