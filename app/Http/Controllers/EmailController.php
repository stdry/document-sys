<?php

namespace App\Http\Controllers;

use App\Mail\ApprovalFile;
use App\Mail\ShareFile;
use App\Models\File;
use App\Models\FileShare;
use Illuminate\Http\Request;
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

        $share = FileShare::create([
            'file_id' => $file->id,
            'by_link' => false,
            'email' => $request->email,
            'role' => $request->role ?: 'Preview',
            'expires_at' => $request->expires_at ?: null,
        ]);

        $data = [
            'subject' => 'A file was shared with you: ' . $file->name,
            'title' => 'File Shared',
            'body' => 'A file has been shared with you.',
            'share_id' => $share->id,
            'file_id' => $file->id,
            'file_name' => $file->name,
            'link' => URL::route('public.share.files', $share->id),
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
