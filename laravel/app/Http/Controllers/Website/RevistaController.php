<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Revista;
use Illuminate\Http\Request;

class RevistaController extends Controller
{
    public function index()
    {
        $revistas = Revista::where('status', 'published')
            ->latest('published_at')
            ->paginate(12);

        return view('website.revistas.index', compact('revistas'));
    }

    public function show(string $slug)
    {
        $revista = Revista::where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        return view('website.revistas.show', compact('revista'));
    }

    public function download(string $slug)
    {
        $revista = Revista::where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        if (!$revista->file_path || !file_exists(storage_path('app/' . $revista->file_path))) {
            abort(404, 'Arquivo não encontrado');
        }

        return response()->file(storage_path('app/' . $revista->file_path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $revista->slug . '.pdf"',
        ]);
    }
}