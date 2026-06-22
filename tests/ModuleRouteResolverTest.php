<?php

declare(strict_types=1);

namespace Webkernel\Component\Routing\Tests;

use PHPUnit\Framework\TestCase;
use Webkernel\Component\Config\Platform\PlatformConfigStore;
use Webkernel\Component\Routing\Enums\HomeBindingMode;
use Webkernel\Component\Routing\Http\ModuleRouteRegistry;
use Webkernel\Component\Routing\Http\ModuleRouteResolver;

final class ModuleRouteResolverTest extends TestCase
{
    private ?array $previousRoutes = null;

    protected function setUp(): void
    {
        $store = new PlatformConfigStore();
        $config = $store->read();
        $this->previousRoutes = $config['routes'] ?? null;

        unset($config['routes']['modules']['demo-module']);
        $store->write($config);
    }

    protected function tearDown(): void
    {
        if ($this->previousRoutes === null) {
            return;
        }

        $store = new PlatformConfigStore();
        $config = $store->read();
        $config['routes'] = $this->previousRoutes;
        $store->write($config);
    }

    public function test_discovered_routes_resolve_default_and_configured_paths(): void
    {
        $registry = new ModuleRouteRegistry();
        $registry->discover('demo-module', 'cloud');

        $store = new PlatformConfigStore();
        $resolver = new ModuleRouteResolver($registry, $store);

        $this->assertSame('/cloud', $resolver->path('demo-module', 'cloud'));

        $config = $store->read();
        $config['routes']['modules']['demo-module']['cloud'] = 'hosting';
        $store->write($config);

        $this->assertSame('/hosting', $resolver->path('demo-module', 'cloud'));
    }

    public function test_dotted_keys_map_to_nested_default_paths(): void
    {
        $registry = new ModuleRouteRegistry();
        $registry->discover('payroll', 'invoices.create');

        $this->assertSame('invoices/create', ModuleRouteRegistry::defaultPathFromKey('invoices.create'));
    }

    public function test_assigned_module_route_mounts_at_root(): void
    {
        $registry = new ModuleRouteRegistry();
        $registry->discover('demo-module', 'cloud');

        $store = new PlatformConfigStore();
        $config = $store->read();
        $config['routes']['home'] = 'demo-module.cloud';
        $config['routes']['home_mode'] = HomeBindingMode::Assign->value;
        $store->write($config);

        $resolver = new ModuleRouteResolver($registry, $store);

        $this->assertFalse($resolver->homeNeedsRootController());
        $this->assertSame('/', $resolver->path('demo-module', 'cloud'));
        $this->assertSame(HomeBindingMode::Assign, $resolver->homeBindingMode());
    }

    public function test_module_route_can_redirect_instead_of_assign(): void
    {
        $registry = new ModuleRouteRegistry();
        $registry->discover('demo-module', 'cloud');

        $store = new PlatformConfigStore();
        $config = $store->read();
        $config['routes']['home'] = 'demo-module.cloud';
        $config['routes']['home_mode'] = HomeBindingMode::Redirect->value;
        $store->write($config);

        $resolver = new ModuleRouteResolver($registry, $store);

        $this->assertTrue($resolver->homeNeedsRootController());
        $this->assertSame('/cloud', $resolver->path('demo-module', 'cloud'));
        $this->assertSame('/cloud', $resolver->modulePath('demo-module', 'cloud'));
    }
}
