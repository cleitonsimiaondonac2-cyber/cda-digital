<?php
namespace App\Http\Controllers\Membro;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
class SegurancaController extends Controller {
  public function index(){ return view('membro.seguranca.index'); }
  public function senha(Request $request){ return redirect()->back(); }
  public function twoFactor(Request $request){ return redirect()->back(); }
}
