<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Parceiro;
use Illuminate\Http\Request;

class ParceiroController extends Controller
{
    public function index()
    {
        $parceiros = Parceiro::where('status', 'active')
            ->orderBy('sort_order')
            ->get();

        return view('website.parceiros.index', compact('parceiros'));
    }
}