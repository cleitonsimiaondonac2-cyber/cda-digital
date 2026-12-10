<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Document;
use Illuminate\Http\Request;

class VerificarController extends Controller
{
    public function index()
    {
        return view('website.verificar.index');
    }

    public function assinado(Request $request, string $user)
    {
        // Verify if a document was signed by a specific user
        // This is a placeholder implementation
        $documento = Document::where('slug', $request->get('documento'))
            ->where('status', 'published')
            ->with('versions.files')
            ->first();

        return view('website.verificar.assinado', compact('documento', 'user'));
    }
}