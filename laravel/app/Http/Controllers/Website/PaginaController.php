<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Pagina;
use Illuminate\Http\Request;

class PaginaController extends Controller
{
    public function show(string $slug)
    {
        $pagina = Pagina::where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        return view('website.paginas.show', compact('pagina'));
    }
}