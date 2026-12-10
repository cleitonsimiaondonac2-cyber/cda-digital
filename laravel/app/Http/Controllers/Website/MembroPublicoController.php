<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Http\Request;

class MembroPublicoController extends Controller
{
    public function index()
    {
        $membros = Member::where('status', 'active')
            ->select('id', 'member_number', 'full_name', 'license_number', 'joined_on')
            ->orderBy('full_name')
            ->paginate(25);

        return view('website.membros.index', compact('membros'));
    }
}