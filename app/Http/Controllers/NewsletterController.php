<?php

namespace App\Http\Controllers;

use App\Http\Requests\NewsletterRequest;
use App\Models\Newsletter;
use Illuminate\Http\RedirectResponse;

class NewsletterController extends Controller
{
    public function store(NewsletterRequest $request): RedirectResponse
    {
        Newsletter::create($request->validated());

        // A corrected submission can come from the POST-only error page.
        $redirect = url()->previous() === route('newsletter.store')
            ? redirect()->route('/')
            : redirect()->back();

        return $redirect->with('success', 'You have been subscribed to our newsletter.');
    }
}
