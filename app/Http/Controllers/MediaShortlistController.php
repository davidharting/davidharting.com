<?php

namespace App\Http\Controllers;

use App\Models\Media;
use Illuminate\Http\RedirectResponse;

/**
 * Lets David add or remove a media item from his shortlist straight from the Backlog page.
 */
class MediaShortlistController extends Controller
{
    public function store(Media $media): RedirectResponse
    {
        $media->shortlist();

        return back();
    }

    public function destroy(Media $media): RedirectResponse
    {
        $media->unshortlist();

        return back();
    }
}
