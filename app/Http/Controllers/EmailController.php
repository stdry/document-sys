<?php

namespace App\Http\Controllers;

use App\Mail\ApprovalFile;
use App\Mail\ShareFile;
use App\Models\File;
use App\Models\FileShare;
use App\Services\ShareService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class EmailController extends Controller
{
    public function SendShareFileEmail($id, Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $file = File::findOrFail($id);
        $shareService = app(ShareService::class);

        $share = FileShare::create([
            'token' => $shareService->generateToken(),
            'file_id' => $file->id,
            'created_by' => Auth::id(),
            'by_link' => false,
            'email' => strtolower(trim((string) $request->email)),
            'role' => $request->role ?: 'Preview',
            'expires_at' => $request->expires_at ?: null,
        ]);

        $shareKey = $share->token ?: $share->id;
        $data = [
            'subject' => 'A file was shared with you: ' . $file->name,
            'title' => 'File Shared',
            'body' => 'A file has been shared with you.',
            'share_id' => $shareKey,
            'role' => $share->role,
            'file_id' => $file->id,
            'file_name' => $file->name,
            'link' => URL::route('public.share.files', $shareKey),
        ];

        Mail::to($request->email)->send(new ShareFile($data));

        return redirect($request->curent_link ?: url()->previous());
    }

    public function SendApprovalFileEmail($id, Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'resolution' => 'required|string',
        ]);

        $file = File::findOrFail($id);
        $data = [
            'subject' => 'Approval requested for: ' . $file->name,
            'title' => 'Approval Request',
            'body' => 'You have been invited to approve a document.',
            'file_id' => $file->id,
            'file_name' => $file->name,
            'resolution' => $request->resolution,
        ];

        Mail::to($request->email)->send(new ApprovalFile($data));

        return redirect($request->curent_link ?: url()->previous());
    }
}
