<?php

namespace App\Http\Controllers;

class SpaController extends Controller
{
    public function __invoke()
    {
        $spa = public_path('spa.html');
        abort_unless(is_file($spa), 503, 'The site build is missing.');

        return response()->file($spa, ['Content-Type' => 'text/html; charset=UTF-8']);
    }
}
