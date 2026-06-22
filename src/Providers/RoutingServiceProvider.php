<?php

declare(strict_types=1);

namespace Webkernel\Component\Routing\Providers;

use Illuminate\Support\ServiceProvider;
use Webkernel\Component\Routing\Http\ModuleRouteRegistry;
use Webkernel\Component\Routing\Http\ModuleRouteResolver;
use Webkernel\Component\Routing\Http\PanelMountResolver;
use Webkernel\Component\Routing\Http\RoutingMapLayout;
use Webkernel\Component\Routing\Macros\RouteMacros;
use Webkernel\Component\Routing\Models\ModuleRoute;
use Webkernel\Component\Routing\Sources\ModuleRouteRowSource;

final class RoutingServiceProvider extends ServiceProvider
{
    #[\Override]
    public function register(): void
    {
        $this->app->singleton(ModuleRouteRegistry::class);
        $this->app->singleton(ModuleRouteResolver::class);
        $this->app->singleton(PanelMountResolver::class);
        $this->app->singleton(RoutingMapLayout::class);

        RouteMacros::register();
    }

    public function boot(): void
    {
        ModuleRoute::usingSource(new ModuleRouteRowSource(
            $this->app->make(ModuleRouteRegistry::class),
            $this->app->make(ModuleRouteResolver::class),
        ));
    }
}
