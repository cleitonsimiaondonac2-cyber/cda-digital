<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactoController extends Controller
{
    public function index()
    {
        return view('website.contacto.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nome' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'assunto' => 'required|string|max:255',
            'mensagem' => 'required|string|max:5000',
        ]);

        // Here you would typically send an email or store in database
        // For now, just return success
        return back()->with('estado', 'Mensagem enviada com sucesso. Entraremos em contacto em breve.');
    }
}