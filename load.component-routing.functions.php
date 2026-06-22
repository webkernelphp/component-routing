<?php

declare(strict_types=1);

// @package webkernel/component-routing/load.component-routing.functions.php

use Webkernel\Component\Routing\Http\ModuleRouteResolver;

if (! function_exists('module_route_path')) {
    function module_route_path(string $module, string $key): string
    {
        return app(ModuleRouteResolver::class)->path($module, $key);
    }
}
