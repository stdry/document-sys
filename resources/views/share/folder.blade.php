<!DOCTYPE html>
<html lang="en">
<head>
    <title>{{ config('app.name', 'Docsys') }} - Shared Folder</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link href="{{ asset('metronic_8.2.6/plugins/global/plugins.bundle.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('metronic_8.2.6/css/style.bundle.css') }}" rel="stylesheet" type="text/css" />
</head>
<body id="kt_body" class="app-blank">
<div class="d-flex flex-column flex-root">
    <div class="d-flex flex-column flex-center flex-column-fluid p-10">
        <div class="card card-flush w-lg-800px">
            <div class="card-header pt-8">
                <div class="card-title">
                    <h2 class="fw-bold mb-1">Shared Folder: {{ $folder->name }}</h2>
                    <div class="text-muted fs-7">Role: {{ $share->role }} @if($share->expires_at) · Expires: {{ $share->expires_at->format('d M Y H:i') }} @endif</div>
                </div>
                <div class="card-toolbar">
                    <a href="{{ route('public.share.folder.download', $share->token ?: $share->id) }}" class="btn btn-sm btn-primary">
                        <i class="ki-duotone ki-folder-down fs-4 me-1"><span class="path1"></span><span class="path2"></span></i>
                        Download ZIP
                    </a>
                </div>
            </div>
            <div class="card-body pt-0">
                <div class="table-responsive">
                    <table class="table align-middle table-row-dashed fs-6 gy-4">
                        <thead>
                            <tr class="text-gray-500 fw-semibold fs-7 text-uppercase">
                                <th>Name</th><th>Number</th><th>Type</th><th>Size</th><th>Updated</th>
                            </tr>
                        </thead>
                        <tbody class="fw-semibold text-gray-700">
                            @forelse($files as $file)
                                <tr>
                                    <td>{{ $file->name }}</td>
                                    <td>{{ $file->document_number ?: '-' }}</td>
                                    <td>{{ strtoupper($file->attachment->file_type ?? pathinfo((string)$file->name, PATHINFO_EXTENSION) ?: '-') }}</td>
                                    <td>{{ $file->attachment ? bytesToHuman($file->attachment->file_size) : '-' }}</td>
                                    <td>{{ formatDateID($file->updated_at) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-muted text-center py-8">No files in this folder.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="text-muted fs-8 mt-4">Shared via {{ config('app.name', 'Docsys') }}. Access may be revoked or expired by owner.</div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
