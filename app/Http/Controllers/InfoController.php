<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class InfoController extends Controller
{
    public function agreement()
    {
        return view('info.agreement');
    }
    public function photos()
    {
        return view('info.photos');
    }
} 