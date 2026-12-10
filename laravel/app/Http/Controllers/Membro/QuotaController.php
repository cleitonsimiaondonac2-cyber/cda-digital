<?php
namespace App\Http\Controllers\Membro;
use App\Http\Controllers\Controller;
use App\Models\Quota;
class QuotaController extends Controller {
  public function index(){ return view('membro.quotas.index'); }
  public function show(Quota $quota){ return view('membro.quotas.show', compact('quota')); }
  public function talao(Quota $quota){ return view('membro.quotas.talao', compact('quota')); }
  public function comprovativo(Quota $quota){ return view('membro.quotas.comprovativo', compact('quota')); }
  public function declaracaoQuitacao(){ return view('membro.declaracao-quitacao'); }
}
