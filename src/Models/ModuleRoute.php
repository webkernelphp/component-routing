<?php

declare(strict_types=1);

namespace Webkernel\Component\Routing\Models;

use Webkernel\EloquentExtension\Models\ArrayModel;

final class ModuleRoute extends ArrayModel
{
    public $incrementing = false;

    protected $keyType = 'string';

    /** @var array<string, string> */
    protected array $schema = [
        'id' => 'string',
        'surface' => 'string',
        'module' => 'string',
        'key' => 'string',
        'method' => 'string',
        'label' => 'string',
        'default_path' => 'string',
        'path' => 'string',
    ];

    #[\Override]
    protected function sushiShouldCache(): bool
    {
        return false;
    }
}
