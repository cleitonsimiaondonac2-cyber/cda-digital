<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\Http\Request;

class ActividadeController extends Controller
{
    public function index()
    {
        $atividades = Activity::where('status', 'published')
            ->where('starts_at', '<=', now())
            ->latest('starts_at')
            ->paginate(10);

        return view('website.atividades.index', compact('atividades'));
    }

    public function show(string $slug)
    {
        $atividade = Activity::where('slug', $slug)
            ->where('status', 'published')
            ->where('starts_at', '<=', now())
            ->firstOrFail();

        return view('website.atividades.show', compact('atividade'));
    }
}