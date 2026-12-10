<?php
namespace App\Http\Controllers\Membro;
use App\Http\Controllers\Controller;
use App\Models\Request as ReqModel;
use Illuminate\Http\Request;
class RequerimentoController extends Controller {
  public function index(){ return view('membro.requerimentos.index'); }
  public function create(){ return view('membro.requerimentos.create'); }
  public function store(Request $request){ return redirect()->route('membro.requerimentos.index'); }
  public function show($request){ return view('membro.requerimentos.show', compact('request')); }
  public function anexos(Request $request, $req){ return redirect()->back(); }
}
