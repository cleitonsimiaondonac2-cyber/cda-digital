<?php
namespace App\Http\Controllers\Membro;
use App\Http\Controllers\Controller;
use App\Models\Document;
class DocumentoController extends Controller {
  public function index(){ return view('membro.documentos.index'); }
  public function show(Document $document){ return view('membro.documentos.show', compact('document')); }
}
