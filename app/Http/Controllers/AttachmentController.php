<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    /**
     * Stream an attachment inline (used for image rendering and previews).
     */
    public function show(Attachment $attachment): StreamedResponse
    {
        $this->authorize('view', $attachment->post);
        $this->ensureFileExists($attachment);

        return Storage::disk($attachment->disk)->response($attachment->path, $attachment->original_name);
    }

    /**
     * Download an attachment with its original filename.
     */
    public function download(Attachment $attachment): StreamedResponse
    {
        $this->authorize('view', $attachment->post);
        $this->ensureFileExists($attachment);

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
    }

    /**
     * Abort with a 404 when the underlying file is missing.
     */
    private function ensureFileExists(Attachment $attachment): void
    {
        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);
    }
}
