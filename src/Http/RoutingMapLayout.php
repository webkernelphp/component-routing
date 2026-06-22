<?php

declare(strict_types=1);

namespace Webkernel\Component\Routing\Http;

use Illuminate\Support\Arr;
use Webkernel\Component\Config\Platform\PlatformConfigStore;

final readonly class RoutingMapLayout
{
    private const int ROOT_X = 64;

    private const int ROOT_Y = 72;

    private const int HUB_X = 196;

    private const int HUB_Y = 148;

    private const int ELBOW_X = 278;

    private const int COLUMN_X = 360;

    private const int PANEL_Y = 72;

    private const int PANEL_STEP = 132;

    private const int MODULE_SECTION_Y = 280;

    private const int MODULE_X = 64;

    private const int ROUTE_X = 360;

    private const int ROUTE_STEP = 108;

    private const int MODULE_ROW_GAP = 28;

    private const int NODE_WIDTH = 240;

    private const int NODE_HEIGHT = 88;

    private const int JUNCTION_SIZE = 40;

    private const int ELBOW_SIZE = 22;

    public function __construct(
        private PlatformConfigStore $store,
    ) {}

    /**
     * @return array<string, array{x: int, y: int}>
     */
    public function positions(): array
    {
        $nodes = Arr::get($this->store->routes(), 'layout.nodes', []);

        if (! is_array($nodes)) {
            return [];
        }

        $positions = [];

        foreach ($nodes as $id => $position) {
            if (! is_string($id)) {
                continue;
            }
            if (! is_array($position)) {
                continue;
            }
            $x = $position['x'] ?? null;
            $y = $position['y'] ?? null;

            if (! is_int($x) && ! is_numeric($x)) {
                continue;
            }

            if (! is_int($y) && ! is_numeric($y)) {
                continue;
            }

            $positions[$id] = [
                'x' => (int) $x,
                'y' => (int) $y,
            ];
        }

        if (isset($positions['home']) && ! isset($positions['root'])) {
            $positions['root'] = $positions['home'];
        }

        return $positions;
    }

    public function moduleHue(string $module): int
    {
        return abs(crc32($module)) % 360;
    }

    public function moduleAccent(string $module): string
    {
        return 'hsl(' . $this->moduleHue($module) . ' 58% 46%)';
    }

    /**
     * @return array{x: int, y: int}
     */
    public function positionFor(string $id, string $kind, array $flow = []): array
    {
        $saved = $this->positions()[$id] ?? null;

        if ($saved !== null) {
            return $saved;
        }

        return match ($kind) {
            'root' => ['x' => self::ROOT_X, 'y' => self::ROOT_Y],
            'hub' => ['x' => self::HUB_X, 'y' => self::HUB_Y],
            'panel' => [
                'x' => self::COLUMN_X,
                'y' => self::PANEL_Y + ((int) ($flow['panel_index'] ?? 0) * self::PANEL_STEP),
            ],
            'group' => [
                'x' => self::MODULE_X,
                'y' => (int) ($flow['module_row_y'] ?? self::MODULE_SECTION_Y),
            ],
            'route' => [
                'x' => self::ROUTE_X,
                'y' => (int) ($flow['route_y'] ?? self::MODULE_SECTION_Y),
            ],
            default => ['x' => self::MODULE_X, 'y' => self::MODULE_SECTION_Y],
        };
    }

    /**
     * @param  array<string, list<string>>  $routesByModule
     * @return array<string, array{module_row_y: int, routes: array<string, int>}>
     */
    public function moduleFlowRows(array $routesByModule): array
    {
        $rows = [];
        $currentY = self::MODULE_SECTION_Y;

        foreach ($routesByModule as $module => $routeIds) {
            $routeCount = max(count($routeIds), 1);
            $blockHeight = $routeCount * self::ROUTE_STEP;
            $moduleY = $currentY + (int) ((($routeCount - 1) * self::ROUTE_STEP) / 2);

            $rows[$module] = [
                'module_row_y' => $moduleY,
                'routes' => [],
            ];

            foreach (array_values($routeIds) as $index => $routeId) {
                $rows[$module]['routes'][$routeId] = $currentY + ($index * self::ROUTE_STEP);
            }

            $currentY += $blockHeight + self::MODULE_ROW_GAP;
        }

        return $rows;
    }

    /**
     * @param  array{x: int, y: int}  $hub
     * @param  array{x: int, y: int}  $target
     * @return array{x: int, y: int}
     */
    public function elbowFor(array $hub, array $target): array
    {
        $targetCenterY = (int) $target['y'] + self::NODE_HEIGHT / 2;

        return [
            'x' => self::ELBOW_X,
            'y' => (int) ($hub['y'] + (($targetCenterY - $hub['y']) * 0.55)),
        ];
    }

    public function junctionSize(string $kind): int
    {
        return $kind === 'elbow' ? self::ELBOW_SIZE : self::JUNCTION_SIZE;
    }

    /**
     * @param  list<array<string, mixed>>  $nodes
     * @return array{width: int, height: int}
     */
    public function canvasSize(array $nodes): array
    {
        $maxX = 960;
        $maxY = 720;

        foreach ($nodes as $node) {
            $kind = (string) ($node['kind'] ?? '');
            $isJunction = in_array($kind, ['junction', 'elbow'], true);
            $width = $isJunction ? $this->junctionSize($kind) : self::NODE_WIDTH;
            $height = $isJunction ? $this->junctionSize($kind) : self::NODE_HEIGHT;

            $maxX = max($maxX, (int) ($node['x'] ?? 0) + $width + 96);
            $maxY = max($maxY, (int) ($node['y'] ?? 0) + $height + 96);
        }

        return [
            'width' => $maxX,
            'height' => $maxY,
        ];
    }

    public function persistNodePosition(string $id, int $x, int $y): void
    {
        $config = $this->store->read();
        $config['routes']['layout']['nodes'][$id] = [
            'x' => max(0, $x),
            'y' => max(0, $y),
        ];
        $this->store->write($config);
    }

    /**
     * @param  list<string>  $activeNodeIds
     */
    public function pruneStalePositions(array $activeNodeIds): void
    {
        $config = $this->store->read();
        $nodes = Arr::get($config, 'routes.layout.nodes', []);

        if (! is_array($nodes) || $nodes === []) {
            return;
        }

        $allowed = array_fill_keys($activeNodeIds, true);

        if (isset($nodes['home'], $allowed['root']) && ! isset($nodes['root'])) {
            $nodes['root'] = $nodes['home'];
            unset($nodes['home']);
        }

        $pruned = [];

        foreach ($nodes as $id => $position) {
            if (! is_string($id)) {
                continue;
            }
            if (! isset($allowed[$id])) {
                continue;
            }
            if (! is_array($position)) {
                continue;
            }

            $pruned[$id] = $position;
        }

        if (count($pruned) === count($nodes)) {
            return;
        }

        $config['routes']['layout']['nodes'] = $pruned;
        $this->store->write($config);
    }
}
