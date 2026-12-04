<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * Головна сторінка замість замикання в routes/web.php (сумісність із route:cache).
 */
class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home');
    }
}
