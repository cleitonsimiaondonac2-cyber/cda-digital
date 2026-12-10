<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DocumentCategory;
use Illuminate\Http\Request;

class DocumentoController extends Controller
{
    public function index(Request $request)
    {
        $query = Document::where('status', 'published')
            ->with('category')
            ->latest('curated_at');

        if ($request->filled('tipo')) {
            $query->where('type', $request->tipo);
        }

        if ($request->filled('categoria')) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('slug', $request->categoria);
            });
        }

        if ($request->filled('ano')) {
            $query->where('year', $request->ano);
        }

        $documentos = $query->paginate(20)->withQueryString();

        $categorias = DocumentCategory::orderBy('sort_order')->get();
        $tipos = Document::where('status', 'published')
            ->distinct()
            ->pluck('type')
            ->filter()
            ->values();

        return view('website.documentos.index', compact('documentos', 'categorias', 'tipos'));
    }

    public function show(string $slug)
    {
        $documento = Document::where('slug', $slug)
            ->where('status', 'published')
            ->with(['category', 'versions.files'])
            ->firstOrFail();

        return view('website.documentos.show', compact('documento'));
    }

    public function download(string $slug)
    {
        $documento = Document::where('slug', $slug)
            ->where('status', 'published')
            ->with(['versions.files' => function ($q) {
                $q->where('mime_type', 'application/pdf')->latest('id')->first();
            }])
            ->firstOrFail();

        $versao = $documento->versions->first();
        if (!$versao || !$versao->files->first()) {
            abort(404, 'Arquivo não encontrado');
        }

        $arquivo = $versao->files->first();

        return response()->file(storage_path('app/' . $arquivo->storage_key), [
            'Content-Type' => $arquivo->mime_type,
            'Content-Disposition' => 'inline; filename="' . $arquivo->original_filename . '"',
        ]);
    }
}