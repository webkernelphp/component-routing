<?php

declare(strict_types=1);

namespace Webkernel\Component\Routing\Http;

use Illuminate\Support\Arr;
use Webkernel\Component\Config\Platform\PlatformConfigStore;
use Webkernel\Component\Routing\Enums\HomeBindingMode;

final class ModuleRouteResolver
{
    /** @var list<string> */
    private const FIXED_PANEL_IDS = ['installer'];

    public function __construct(
        private readonly ModuleRouteRegistry $registry,
        private readonly PlatformConfigStore $store,
    ) {}

    public function path(string $module, string $key): string
    {
        if ($this->isAssignedToRoot($module, $key)) {
            return '/';
        }

        return $this->modulePath($module, $key);
    }

    public function modulePath(string $module, string $key): string
    {
        $declaration = $this->registry->declaration($module, $key);
        $fallback = $declaration?->defaultPath ?? ModuleRouteRegistry::normalizePath($key);
        $configured = $this->configuredPath($module, $key);

        return '/' . ($configured ?? $fallback);
    }

    public function isAssignedToRoot(string $module, string $key): bool
    {
        return $this->homeBindingMode() === HomeBindingMode::Assign
            && $this->homeTarget() === "{$module}.{$key}";
    }

    public function homeNeedsRootController(): bool
    {
        return $this->homeBindingMode() === HomeBindingMode::Redirect;
    }

    public function configuredPath(string $module, string $key): ?string
    {
        $value = Arr::get($this->store->routes(), "modules.{$module}.{$key}");

        if (! is_string($value) || $value === '') {
            return null;
        }

        return ModuleRouteRegistry::normalizePath($value);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public function setPath(string $module, string $key, string $path, array $config): array
    {
        $config['routes']['modules'][$module][$key] = ModuleRouteRegistry::normalizePath($path);

        return $config;
    }

    public function persistPath(string $module, string $key, string $path): void
    {
        $config = $this->store->read();
        $config = $this->setPath($module, $key, $path, $config);
        $this->store->write($config);
    }

    public function homeTarget(): string
    {
        $home = Arr::get($this->store->routes(), 'home', 'system');

        return is_string($home) && $home !== '' ? $home : 'system';
    }

    public function homeBindingMode(): HomeBindingMode
    {
        $mode = Arr::get($this->store->routes(), 'home_mode');

        if ($mode === HomeBindingMode::Assign->value) {
            return HomeBindingMode::Assign;
        }

        if ($mode === HomeBindingMode::Redirect->value) {
            return HomeBindingMode::Redirect;
        }

        return HomeBindingMode::Redirect;
    }

    public function persistHomeBinding(string $target, HomeBindingMode $mode): void
    {
        $config = $this->store->read();
        $config['routes']['home'] = trim($target);
        $config['routes']['home_mode'] = $mode->value;
        $this->store->write($config);
    }

    public function persistHomeTarget(string $target): void
    {
        $this->persistHomeBinding($target, $this->homeBindingMode());
    }

    public function homeRedirectUrl(): string
    {
        $home = $this->homeTarget();

        if ($this->isPanelTarget($home)) {
            return filament()->getPanel($home)->getUrl();
        }

        if (str_contains($home, '.')) {
            [$module, $key] = explode('.', $home, 2);

            return url($this->modulePath($module, $key));
        }

        return url('/' . ltrim($home, '/'));
    }

    public function isPanelTarget(string $target): bool
    {
        foreach (filament()->getPanels() as $panel) {
            if ($panel->getId() === $target) {
                return true;
            }
        }

        return false;
    }

    public function isAssignablePanelTarget(string $target): bool
    {
        return $this->isPanelTarget($target) && ! in_array($target, self::FIXED_PANEL_IDS, true);
    }

    public function isFixedPanel(string $panelId): bool
    {
        return in_array($panelId, self::FIXED_PANEL_IDS, true);
    }

    public function homeBindingKind(): string
    {
        return $this->homeBindingMode()->value;
    }
}
