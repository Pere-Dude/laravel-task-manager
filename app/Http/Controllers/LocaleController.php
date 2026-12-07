<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function update(Request $request, string $locale): RedirectResponse
    {
        if (! in_array($locale, ['en', 'ru'], true)) {
            abort(400);
        }

        $request->user()->update(['locale' => $locale]);

        return back();
    }
}
