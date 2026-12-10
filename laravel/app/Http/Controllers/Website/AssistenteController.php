<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AssistenteController extends Controller
{
    public function index()
    {
        return view('website.assistente.index');
    }
}