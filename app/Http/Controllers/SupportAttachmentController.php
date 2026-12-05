<?php

namespace App\Http\Controllers;

use App\Models\SupportAttachment;
use App\Support\SupportMessageAttachments;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SupportAttachmentController extends Controller
{
    public function customer(Request $request, SupportAttachment $attachment): BinaryFileResponse
    {
        abort_unless($attachment->message->conversation->customer_id === $request->user('customer')->id, 404);

        return $this->download($attachment);
    }

    public function staff(Request $request, SupportAttachment $attachment): BinaryFileResponse
    {
        abort_unless($request->user('web')?->canAccessPanel(Filament::getPanel('studio')), 403);

        return $this->download($attachment);
    }

    private function download(SupportAttachment $attachment): BinaryFileResponse
    {
        $storage = Storage::disk('local');
        abort_unless(str_starts_with($attachment->path, SupportMessageAttachments::DIRECTORY.'/')
            && $storage->exists($attachment->path), 404);

        return response()->download($storage->path($attachment->path), $attachment->name, [
            'Content-Type' => 'application/octet-stream',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
