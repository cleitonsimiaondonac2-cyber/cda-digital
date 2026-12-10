<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;

class EventoController extends Controller
{
    public function index()
    {
        $eventos = Event::where('status', 'published')
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->paginate(10);

        return view('website.eventos.index', compact('eventos'));
    }

    public function show(string $slug)
    {
        $evento = Event::where('slug', $slug)
            ->where('status', 'published')
            ->where('starts_at', '>=', now())
            ->firstOrFail();

        return view('website.eventos.show', compact('evento'));
    }
}