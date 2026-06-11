<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;

class ProfileController extends Controller
{
    public function show()
    {
        $center = auth()->user()->center;

        return view('partner.profile', compact('center'));
    }
}
