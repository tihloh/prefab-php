<?php
declare(strict_types=1);
namespace Tihloh\Prefab\AI\Contracts;

use Tihloh\Prefab\AI\Request;
use Tihloh\Prefab\AI\Response;

interface ProviderInterface
{
    public function generate(Request $request): Response;
}
