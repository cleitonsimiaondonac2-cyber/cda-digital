<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Models\Activity;
use App\Models\Document;
use App\Models\Page;

class HomeController extends Controller
{
    public function index()
    {
        $noticiasRecentes = News::where('status', 'published')
            ->where('published_at', '<=', now())
            ->latest('published_at')
            ->take(5)
            ->get();

        $atividadesRecentes = Activity::where('status', 'published')
            ->where('starts_at', '<=', now())
            ->latest('starts_at')
            ->take(5)
            ->get();

        $eventosProximos = Activity::where('status', 'published')
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->take(5)
            ->get();

        $documentosRecentes = Document::where('status', 'published')
            ->latest('curated_at')
            ->take(5)
            ->get();

        $contadores = [
            'noticias' => News::where('status', 'published')->count(),
            'atividades' => Activity::where('status', 'published')->count(),
            'eventos' => Activity::where('status', 'published')->count(),
            'documentos' => Document::where('status', 'published')->count(),
        ];

        $slides = Page::where('slug', 'home-slides')
            ->where('status', 'published')
            ->first();

        return view('website.home', compact(
            'noticiasRecentes',
            'atividadesRecentes',
            'eventosProximos',
            'documentosRecentes',
            'contadores',
            'slides'
        ));
    }
}