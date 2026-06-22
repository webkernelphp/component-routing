<?php

declare(strict_types=1);

namespace Webkernel\Component\Routing\Macros;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Webkernel\Component\Routing\Http\ModuleRouteRegistry;

final class RouteMacros
{
    public static function register(): void
    {
        foreach (['get', 'post', 'put', 'patch', 'delete'] as $verb) {
            $macro = 'module' . ucfirst($verb);

            RouteFacade::macro($macro, static function (
                string $module,
                string $key,
                array|string|callable|null $action = null,
            ) use ($verb): Route {
                app(ModuleRouteRegistry::class)->discover($module, $key, $verb);

                return RouteFacade::{$verb}(module_route_path($module, $key), $action);
            });
        }
    }
}
