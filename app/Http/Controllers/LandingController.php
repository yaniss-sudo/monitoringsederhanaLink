<?php

namespace App\Http\Controllers;

use App\Models\Package;

class LandingController extends Controller
{
    public function index()
    {
        return view('landing', [
            'packages' => Package::active()->ordered()->get(),
        ]);
    }
}
