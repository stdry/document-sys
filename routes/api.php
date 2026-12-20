<?php

use App\Models\File;
use App\Models\Folder;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['throttle:60,1'])->group(function () {
    Route::get('/health', fn () => response()->json(['status' => 'ok', 'app' => config('app.name', 'Docsys')]));

    Route::get('/folders', function (Request $request) {
        $folders = app(PermissionService::class)
            ->filterVisibleFolders(Folder::orderBy('name'), $request->user())
            ->get(['id', 'parent_id', 'name', 'status', 'created_at', 'updated_at']);

        return response()->json(['data' => $folders]);
    })->middleware('api.token:folders.read');

    Route::get('/files', function (Request $request) {
        $files = app(PermissionService::class)
            ->filterVisibleFiles(File::with('attachment')->orderByDesc('created_at'), $request->user())
            ->get(['id', 'folder_id', 'name', 'document_number', 'status', 'ocr_status', 'created_at', 'updated_at']);

        return response()->json(['data' => $files]);
    })->middleware('api.token:files.read');
});
