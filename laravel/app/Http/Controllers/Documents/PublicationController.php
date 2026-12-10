<?php
namespace App\Http\Controllers\Documents;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
class PublicationController extends Controller {
    public function store(Request $r){ return response()->json(['ok'=>true]); }
    public function grants(Request $r){ return response()->json(['ok'=>true]); }
    public function stream(Request $r,$id){ return response()->json(['ok'=>true]); }
}
