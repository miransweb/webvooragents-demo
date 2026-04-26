<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;

final class HomeController
{
    public function index(Request $request, array $params): void
    {
        Response::html(View::renderWithLayout('home', [
            'title' => 'WebVoorAgents — hypothese-demo',
        ]));
    }
}
