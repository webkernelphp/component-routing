<?php

declare(strict_types=1);

namespace Webkernel\Component\Routing\Http;

use Webkernel\Component\Routing\Enums\HomeBindingMode;

final readonly class PanelMountResolver
{
    public function __construct(
        private ModuleRouteResolver $resolver,
    ) {}

    public function mountPath(string $panelId, string $default): string
    {
        if ($this->resolver->homeTarget() !== $panelId) {
            return $default;
        }

        if ($this->resolver->homeBindingMode() !== HomeBindingMode::Assign) {
            return $default;
        }

        return '';
    }
}
