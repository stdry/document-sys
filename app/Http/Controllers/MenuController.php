<?php

namespace App\Http\Controllers;

use App\Models\Folder;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    public function check_folder_name(Request $request)
    {
        abort_unless(Auth::check() && Auth::user()->can('folders.manage'), 403);

        $parentId = $request->input('parent_id');
        $exists = Folder::where('name', $request->section_name)
            ->when($parentId, fn ($q) => $q->where('parent_id', $parentId), fn ($q) => $q->whereNull('parent_id'))
            ->exists();

        $response = $exists
            ? Response::make('This name is already taken', 201)
            : Response::make('OK', 200);

        $response->header('Content-Type', 'text/plain');
        return $response;
    }

    public function section_store(Request $request)
    {
        abort_unless(Auth::check() && Auth::user()->can('folders.manage'), 403);

        $request->validate([
            'section_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('folders', 'name')->where(
                    fn ($q) => $q->whereNull('parent_id')->whereNull('deleted_at')
                ),
            ],
        ]);

        DB::beginTransaction();
        try {
            $root = new Folder();
            $root->name = trim((string) $request->section_name);
            $root->status = 1;
            $root->created_by = Auth::id();
            $root->save();

            app(AuditService::class)->log("Created root section: {$root->name}", [
                'event_type' => 'folder.created',
                'subject' => $root,
                'folder_id' => $root->id,
            ]);

            DB::commit();

            return redirect($request->curent_link ?: route('dashboard'));
        } catch (\Throwable $th) {
            DB::rollBack();
            return back()->with('error', $th->getMessage());
        }
    }
}
