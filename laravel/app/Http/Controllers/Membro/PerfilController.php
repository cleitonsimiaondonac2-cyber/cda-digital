<?php
namespace App\Http\Controllers\Membro;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
class PerfilController extends Controller {
  public function show(){ return view('membro.perfil.show'); }
  public function update(Request $request){ return redirect()->route('membro.perfil.show'); }
}
