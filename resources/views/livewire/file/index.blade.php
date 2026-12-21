<div class="d-flex flex-column flex-column-fluid">
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div id="kt_app_toolbar_container" class="app-container container-xxl d-flex flex-stack">
            <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                <h1 class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                    File Details
                </h1>
                <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                    <li class="breadcrumb-item text-muted">
                        <a href="{{ route('home') }}" class="text-muted text-hover-primary">Home</a>
                    </li>
                    @foreach ($ancestors as $ancestor)
                        <li class="breadcrumb-item">
                            <span class="bullet bg-gray-500 w-5px h-2px"></span>
                        </li>
                        <li class="breadcrumb-item text-muted">
                            <a href="{{ route('folder.index') }}?uuid={{ $ancestor->id }}" class="text-muted text-hover-primary">{{ $ancestor->name }}</a>
                        </li>
                    @endforeach
                    <li class="breadcrumb-item">
                        <span class="bullet bg-gray-500 w-5px h-2px"></span>
                    </li>
                    <li class="breadcrumb-item text-gray-900">{{ $file->name }}</li>
                </ul>
            </div>
        </div>
    </div>

    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container" class="app-container container-xxl">

            <div class="card mb-5 mb-xl-10">
                <div class="card-body pt-9 pb-9">
                    <div class="d-flex flex-wrap flex-sm-nowrap align-items-start">
                        <div class="symbol symbol-60px symbol-lg-75px me-5 mb-4">
                            <div class="symbol-label bg-light-primary">
                                <i class="ki-duotone ki-file fs-2x text-primary">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                            </div>
                        </div>

                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-start flex-wrap mb-2">
                                <div class="d-flex flex-column me-3">
                                    <div class="d-flex align-items-center flex-wrap mb-1">
                                        <span class="text-gray-900 fs-2 fw-bold me-3">{{ $file->name }}</span>
                                        @if (empty($file->lock_status) || $file->lock_status == 0)
                                            <span class="badge badge-light-success">Unlocked</span>
                                        @else
                                            <span class="badge badge-light-warning">Locked</span>
                                        @endif
                                        @if ($activeWorkflow)
                                            <span class="badge ms-2 {{ $activeWorkflow->status === 'approved' ? 'badge-light-success' : ($activeWorkflow->status === 'rejected' ? 'badge-light-danger' : 'badge-light-warning') }}">
                                                Approval: {{ str_replace('_', ' ', ucfirst($activeWorkflow->status)) }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="d-flex flex-wrap fw-semibold fs-6 text-muted gap-4">
                                        <span class="d-flex align-items-center">
                                            <i class="ki-duotone ki-calendar fs-5 me-1"><span class="path1"></span><span class="path2"></span></i>
                                            Updated {{ formatDateTime($file->updated_at) }}
                                        </span>
                                        <span class="d-flex align-items-center">
                                            <i class="ki-duotone ki-user fs-5 me-1"><span class="path1"></span><span class="path2"></span></i>
                                            {{ $file->createdBy->name ?? $file->createdBy->email ?? '-' }}
                                        </span>
                                        @if ($file->folder)
                                            <span class="d-flex align-items-center">
                                                <i class="ki-duotone ki-folder fs-5 me-1"><span class="path1"></span><span class="path2"></span></i>
                                                {{ $file->folder->name }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2 mt-4">
                                @if (empty($file->lock_status) || $file->lock_status == 0)
                                    <button data-bs-toggle="modal" data-bs-target="#kt_modal_lock" type="button" class="btn btn-sm btn-light-warning">
                                        <i class="ki-duotone ki-lock-2 fs-5 me-1"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
                                        Lock
                                    </button>
                                @else
                                    <button wire:click="unlock_file" class="btn btn-sm btn-light-success">
                                        <i class="ki-duotone ki-lock-2 fs-5 me-1"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
                                        Unlock
                                    </button>
                                @endif

                                <button type="button" class="btn btn-sm btn-light-primary" data-bs-toggle="modal" data-bs-target="#kt_modal_reminder">
                                    <i class="ki-duotone ki-notification-bing fs-5 me-1"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                                    Reminder
                                </button>

                                <button type="button" class="btn btn-sm btn-primary" wire:click="updateUploadFiles('Yes')">
                                    <i class="ki-duotone ki-file-up fs-5 me-1"><span class="path1"></span><span class="path2"></span></i>
                                    Upload New Version
                                </button>

                                <a href="{{ route('public.download.files', $file->id) }}" class="btn btn-sm btn-light-info">
                                    <i class="ki-duotone ki-exit-down fs-5 me-1"><span class="path1"></span><span class="path2"></span></i>
                                    Download
                                </a>

                                <a href="{{ route('file.edit', ['uuid' => $file->id]) }}" class="btn btn-sm btn-light">
                                    <i class="ki-duotone ki-setting-2 fs-5 me-1"><span class="path1"></span><span class="path2"></span></i>
                                    Modify
                                </a>
                            </div>
                        </div>
                    </div>

                    @if ($open_form_upload == 'Yes')
                        <div class="separator separator-dashed my-6"></div>
                        <div class="rounded border border-dashed border-gray-300 p-6 bg-lighten">
                            <h4 class="fw-bold mb-4">Upload New Version</h4>
                            <div class="dropzone" x-data="{ isUploading: false, progress: 0 }" x-on:livewire-upload-start="isUploading = true"
                                x-on:livewire-upload-finish="isUploading = false"
                                x-on:livewire-upload-error="isUploading = false"
                                x-on:livewire-upload-progress="progress = $event.detail.progress">

                                <input type="file" class="form-control" id="upload_file" wire:model.live="upload_file" />

                                <div x-show="isUploading" class="mt-3">
                                    <div class="progress h-8px">
                                        <div class="progress-bar bg-primary" role="progressbar" :style="`width: ${progress}%`" x-bind:aria-valuenow="progress" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    <div class="text-muted fs-7 mt-1">Uploading... <span x-text="progress"></span>%</div>
                                </div>
                            </div>

                            @if ($upload_file)
                                @php
                                    $base = log($upload_file->getSize(), 1024);
                                    $suffixes = ['', 'Kb', 'Mb', 'Gb', 'Tb'];
                                    $upload_file_size = round(pow(1024, $base - floor($base)), 2) . ' ' . $suffixes[floor($base)];
                                @endphp
                                <div class="d-flex align-items-center justify-content-between bg-white rounded border p-3 mt-3">
                                    <div class="d-flex align-items-center">
                                        <i class="ki-duotone ki-document fs-2 text-primary me-3"><span class="path1"></span><span class="path2"></span></i>
                                        <div>
                                            <div class="fw-semibold text-gray-800">{{ $upload_file->getClientOriginalName() }}</div>
                                            <div class="text-muted fs-7">{{ $upload_file_size }}</div>
                                        </div>
                                    </div>
                                    <span class="badge badge-light-primary">Ready to upload</span>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            <div class="row g-5 g-xl-10">
                <div class="col-xl-8">
                    <div class="card card-flush mb-5 mb-xl-10">
                        <div class="card-header">
                            <div class="card-title">
                                <h3 class="fw-bold mb-0">File Information</h3>
                            </div>
                            <div class="card-toolbar">
                                <button type="button" id="sendPdfBase64" data-bs-toggle="modal" data-bs-target="#modal_view_pdf" class="btn btn-sm btn-light-primary">
                                    <i class="ki-duotone ki-eye fs-5 me-1"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                                    Preview
                                </button>
                            </div>
                        </div>
                        <div class="card-body pt-0">
                            <div class="table-responsive">
                                <table class="table table-row-bordered align-middle fs-6 gy-4 mb-0">
                                    <tbody class="fw-semibold text-gray-700">
                                        <tr>
                                            <td class="text-muted w-250px">Name</td>
                                            <td class="text-gray-900 fw-bold">{{ $file->name }}</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Document ID</td>
                                            <td class="text-gray-900">
                                                <span class="text-break">{{ $file->id }}</span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Created</td>
                                            <td class="text-gray-900">{{ formatDateTime($file->created_at) }}</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Last Updated</td>
                                            <td class="text-gray-900">{{ formatDateTime($file->updated_at) }}</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Owner / Created By</td>
                                            <td class="text-gray-900">{{ $file->createdBy->name ?? $file->createdBy->email ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Folder</td>
                                            <td class="text-gray-900">{{ $file->folder?->name ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Lock Status</td>
                                            <td>
                                                @if (empty($file->lock_status) || $file->lock_status == 0)
                                                    <span class="badge badge-light-success">Unlocked</span>
                                                @else
                                                    <span class="badge badge-light-warning">Locked</span>
                                                    <span class="text-muted fs-7 ms-2">{{ $file->lockedBy?->name ?? $file->lockedBy?->email ?? '' }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    @if ($activeWorkflow)
                        <div class="card card-flush mb-5 mb-xl-10">
                            <div class="card-header">
                                <div class="card-title">
                                    <h3 class="fw-bold mb-0">Approval Workflow</h3>
                                </div>
                                <div class="card-toolbar">
                                    <span class="badge {{ $activeWorkflow->status === 'approved' ? 'badge-light-success' : ($activeWorkflow->status === 'rejected' ? 'badge-light-danger' : 'badge-light-warning') }}">
                                        {{ str_replace('_', ' ', ucfirst($activeWorkflow->status)) }}
                                    </span>
                                </div>
                            </div>
                            <div class="card-body pt-0">
                                @if($activeWorkflow->summary)
                                    <div class="notice d-flex bg-light-primary rounded border-primary border border-dashed p-4 mb-6">
                                        <div class="d-flex flex-stack flex-grow-1">
                                            <div class="fw-semibold">
                                                <div class="text-gray-900 fw-bold mb-1">Resolution / Instructions</div>
                                                <div class="text-gray-700 fs-6">{{ $activeWorkflow->summary }}</div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                                <div class="table-responsive">
                                    <table class="table table-row-dashed align-middle gs-0 gy-4 mb-0">
                                        <thead>
                                            <tr class="text-muted fw-bold fs-7 text-uppercase">
                                                <th>Step</th>
                                                <th>Assignee</th>
                                                <th>Status</th>
                                                <th class="text-end">Decided At</th>
                                            </tr>
                                        </thead>
                                        <tbody class="fw-semibold text-gray-700">
                                            @foreach ($workflowTasks as $task)
                                                <tr>
                                                    <td>{{ $task->step_order }}. {{ $task->step_name }}</td>
                                                    <td>{{ $task->assignee_email ?: ($task->assignee?->email ?? '-') }}</td>
                                                    <td>
                                                        <span class="badge {{ $task->status === 'approved' ? 'badge-light-success' : ($task->status === 'rejected' ? 'badge-light-danger' : ($task->status === 'pending' ? 'badge-light-warning' : 'badge-light')) }}">
                                                            {{ ucfirst($task->status) }}
                                                        </span>
                                                    </td>
                                                    <td class="text-end">{{ $task->decided_at?->format('Y-m-d H:i') ?: '-' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($file->attachments()->count() > 1)
                        <div class="card card-flush mb-5 mb-xl-10">
                            <div class="card-header">
                                <div class="card-title">
                                    <h3 class="fw-bold mb-0">Version History</h3>
                                </div>
                            </div>
                            <div class="card-body pt-0">
                                <div class="table-responsive">
                                    <table class="table align-middle table-row-dashed fs-6 gy-4 mb-0">
                                        <thead>
                                            <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                                                <th class="min-w-125px">Uploaded</th>
                                                <th class="min-w-200px">File Name</th>
                                                <th class="min-w-100px text-end">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody class="fw-semibold text-gray-700">
                                            @foreach ($file->attachments as $index => $attachment)
                                                <tr>
                                                    <td>{{ formatDateTime($attachment->created_at) }}</td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <span class="text-gray-800">{{ $attachment->name }}</span>
                                                            @if ($index === 0)
                                                                <span class="badge badge-light-primary ms-2">Current</span>
                                                            @endif
                                                        </div>
                                                    </td>
                                                    <td class="text-end">
                                                        <a wire:click="downloadAttachment('{{ $attachment->id }}')" title="Download" class="btn btn-icon btn-sm btn-light btn-active-light-primary me-1">
                                                            <i class="ki-duotone ki-exit-down fs-5"><span class="path1"></span><span class="path2"></span></i>
                                                        </a>
                                                        @if ($index > 0)
                                                            <a wire:click="restoreVersion('{{ $attachment->id }}')" title="Restore" class="btn btn-icon btn-sm btn-light btn-active-light-success me-1">
                                                                <i class="ki-duotone ki-arrows-circle fs-5"><span class="path1"></span><span class="path2"></span></i>
                                                            </a>
                                                            <a wire:click="deleteAttachment('{{ $attachment->id }}')" title="Delete" class="btn btn-icon btn-sm btn-light btn-active-light-danger">
                                                                <i class="ki-duotone ki-trash fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
                                                            </a>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="card card-flush mb-5 mb-xl-10">
                        <div class="card-header">
                            <div class="card-title">
                                <h3 class="fw-bold mb-0">Audit Log</h3>
                            </div>
                        </div>
                        <div class="card-body pt-0">
                            <div class="table-responsive">
                                <table class="table align-middle table-row-dashed fs-6 gy-4 mb-0">
                                    <thead>
                                        <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                                            <th class="min-w-140px">Time</th>
                                            <th class="min-w-160px">User</th>
                                            <th class="min-w-200px">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="fw-semibold text-gray-700">
                                        @forelse ($file->activities as $activity)
                                            <tr>
                                                <td class="text-muted">{{ formatDateTime($activity->created_at) }}</td>
                                                <td>{{ $activity->createdBy->email ?? '-' }}</td>
                                                <td>{!! $activity->activity !!}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="3" class="text-muted text-center py-8">No audit activity yet.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-4">
                    <div class="card card-flush mb-5 mb-xl-10">
                        <div class="card-header">
                            <div class="card-title">
                                <h3 class="fw-bold mb-0">Actions</h3>
                            </div>
                        </div>
                        <div class="card-body pt-0">
                            <div class="d-flex flex-column gap-4">
                                <div class="d-flex align-items-center justify-content-between p-4 bg-light rounded">
                                    <div class="me-3">
                                        <div class="fw-semibold text-gray-900">Share</div>
                                        <div class="text-muted fs-7">Share by email or public link</div>
                                    </div>
                                    <button data-bs-toggle="modal" data-bs-target="#kt_modal_share_file" type="button" class="btn btn-sm btn-primary">
                                        Share
                                    </button>
                                </div>

                                <div class="d-flex align-items-center justify-content-between p-4 bg-light rounded">
                                    <div class="me-3">
                                        <div class="fw-semibold text-gray-900">Approval</div>
                                        <div class="text-muted fs-7">
                                            @if ($activeWorkflow)
                                                Status: {{ str_replace('_', ' ', ucfirst($activeWorkflow->status)) }}
                                            @elseif (!empty($file->approval_status))
                                                Status: {{ $file->approval_status }} (no workflow record)
                                            @else
                                                No active workflow for this file
                                            @endif
                                        </div>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <a href="{{ route('approval.files', $file->id) }}" class="btn btn-sm btn-light-primary">View</a>
                                        <button data-bs-toggle="modal" data-bs-target="#kt_modal_approval" type="button" class="btn btn-sm btn-primary">Start</button>
                                    </div>
                                </div>

                                <div class="d-flex align-items-center justify-content-between p-4 bg-light rounded">
                                    <div class="me-3">
                                        <div class="fw-semibold text-gray-900">E-Sign</div>
                                        <div class="text-muted fs-7">Add signature to document</div>
                                    </div>
                                    <button data-bs-toggle="modal" data-bs-target="#kt_modal_e_sign" type="button" class="btn btn-sm btn-primary">
                                        Open
                                    </button>
                                </div>

                                <div class="separator separator-dashed"></div>

                                <a data-bs-toggle="modal" data-bs-target="#modal_view_pdf" class="btn btn-light-primary w-100">
                                    <i class="ki-duotone ki-eye fs-4 me-1"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                                    Preview Document
                                </a>
                                <a href="{{ route('file.view', ['uuid' => $file->id]) }}" target="_blank" class="btn btn-light w-100">
                                    <i class="ki-duotone ki-exit-right-corner fs-4 me-1"><span class="path1"></span><span class="path2"></span></i>
                                    Open Public Viewer
                                </a>
                                <a href="{{ route('public.download.files', $file->id) }}" class="btn btn-light-info w-100">
                                    <i class="ki-duotone ki-exit-down fs-4 me-1"><span class="path1"></span><span class="path2"></span></i>
                                    Download File
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="card card-flush mb-5 mb-xl-10">
                        <div class="card-header">
                            <div class="card-title">
                                <h3 class="fw-bold mb-0">Reminders</h3>
                            </div>
                            <div class="card-toolbar">
                                <button type="button" class="btn btn-sm btn-light-primary" data-bs-toggle="modal" data-bs-target="#kt_modal_reminder">
                                    Add
                                </button>
                            </div>
                        </div>
                        <div class="card-body pt-0">
                            <div class="text-muted fs-7">
                                Belum ada reminder yang ditampilkan. Gunakan tombol <strong>Add</strong> untuk membuat reminder.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{-- Lock --}}
    <div class="modal fade" id="kt_modal_lock" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mw-650px">
            <div class="modal-content">
                <form class="form" action="none" id="kt_modal_lock_form">
                    <div class="modal-header">
                        <h2 class="fw-bold">Lock files</h2>
                        <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                            <i class="ki-duotone ki-cross fs-1">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                        </div>
                    </div>
                    <div class="modal-body pt-10 pb-15 px-lg-17">
                        <div class="form-group">
                            <div class="d-flex flex-stack">
                                <div class="d-flex">
                                    <div class="d-flex flex-column">
                                        <a href="#" class="fs-5 text-gray-900 text-hover-primary fw-bold">Are
                                            you
                                            sure you want to lock the file?</a>
                                        <div class="fs-6 fw-semibold text-gray-500">Other editors will not be able to
                                            change the metadata or add new versions until the file is unlocked. The file
                                            unlocks automatically after 6 hours if you don't unlock it first.</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button wire:click="lock_file" type="button" class="btn btn-primary">Lock</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Reminder --}}
    <div wire:ignore.self class="modal fade" id="kt_modal_reminder" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mw-650px">
            <div class="modal-content">
                <div class="modal-header" id="kt_modal_reminder_header">
                    <h2>Set reminder to: {{ $file->name }}</h2>
                    <div class="btn btn-sm btn-icon btn-active-color-primary" data-bs-dismiss="modal">
                        <i class="ki-duotone ki-cross fs-1">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                    </div>
                </div>

                <div class="modal-body py-10 px-lg-17">

                    <div class="scroll-y me-n7 pe-7" id="kt_modal_reminder_scroll" data-kt-scroll="true"
                        data-kt-scroll-activate="{default: false, lg: true}" data-kt-scroll-max-height="auto"
                        data-kt-scroll-dependencies="#kt_modal_reminder_header"
                        data-kt-scroll-wrappers="#kt_modal_reminder_scroll" data-kt-scroll-offset="300px">

                        <div class="d-flex flex-column mb-5 fv-row">
                            <div class="row mb-5">
                                <div class="col-md-6">
                                    <x-datetime-picker name="remind_at" placeholder="Date & Time" />
                                </div>
                                <div class="col-md-6">
                                    <input type="email" name="email" class="form-control" placeholder="Email" />
                                </div>
                            </div>
                            <textarea class="form-control form-control" rows="3" name="message" placeholder="Message"></textarea>
                        </div>

                    </div>
                    <div class="modal-footer flex-center">
                        <button type="submit" id="kt_modal_reminder_submit" class="btn btn-primary">
                            <span class="indicator-label">Remind</span>
                        </button>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <div wire:ignore.self class="modal fade" id="modal_view_pdf" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">

            <div class="modal-content">
                <div class="modal-header pb-0 border-0 justify-content-end">
                    <div class="btn btn-sm btn-icon btn-active-color-primary" data-bs-dismiss="modal">
                        <i class="ki-duotone ki-cross fs-1">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                    </div>
                </div>
                <div class="modal-body pt-4 pb-6 px-lg-10">
                    <x-pdf-viewer
                        :url="$link_file"
                        :download-url="route('public.download.files', $file->id)"
                        :can-download="true"
                        :title="$file->name"
                    />
                </div>

                <div class="modal-footer flex-center">
                    <button type="reset" id="modal_view_pdf_cancel" data-bs-dismiss="modal"
                        class="btn btn-light me-3">Cancel</button>

                    <button type="submit" id="modal_view_pdf_submit" class="btn btn-primary">
                        <span class="indicator-label">Save</span>
                        <span class="indicator-progress">Please wait...
                            <span class="spinner-border spinner-border-sm align-middle ms-2"></span></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div wire:ignore.self class="modal fade" id="kt_modal_share_file" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">

            <div class="modal-content">

                <form wire:submit="share_by_email">
                    <div class="modal-header pb-0 border-0 justify-content-end">
                        <div class="btn btn-sm btn-icon btn-active-color-primary" data-bs-dismiss="modal">
                            <i class="ki-duotone ki-cross fs-1">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                        </div>
                    </div>
                    <div class="modal-body pt-10 pb-15 px-lg-17">

                        <div class="mw-lg-600px mx-auto">
                            <div class="mb-13 text-center">
                                <h1 class="mb-3">Share file "{{ $file->name }}"</h1>
                            </div>

                            <div class="mb-10">
                                <h4 class="fs-5 fw-semibold text-gray-800">Share by email</h4>
                                <div class="d-flex flex-column mb-10 fv-row">
                                    <div class="row">
                                        <div class="col-md-12">

                                            {{-- <select wire:model="share_email" name="email" id="share_to_email"
                                                class="form-select form-select-solid" required>
                                                <option></option>
                                                <option value="hubungi.yogi@gmail.com">hubungi.yogi@gmail.com</option>
                                                <option value="noreply.dev.std@gmail.com">noreply.dev.std@gmail.com
                                                </option>
                                                <option value="yanuar@mediatechindo.com">yanuar@mediatechindo.com
                                                </option>
                                            </select> --}}

                                            {{-- <textarea list="browsers" wire:model="invited_emails" list="browsers" type="text"
                                                class="form-control form-control-solid"></textarea> --}}

                                            <input type="text" wire:model="invited_emails"
                                                id="invited_emails"
                                                placeholder="user@example.com, other@example.com"
                                                class="form-control form-control-solid"
                                                {{ $share_by_email_group ? 'disabled' : '' }} />
                                            @error('invited_emails')
                                                <div class="text-danger fs-7 mt-1">{{ $message }}</div>
                                            @enderror
                                        </div>

                                    </div>
                                    <div class="row mt-5">
                                        <div class="col-md-6">
                                            <select wire:model="share_by_email_role" id="share_by_email_role"
                                                class="form-select form-select-solid" required>
                                                <option value="">Select role</option>
                                                <option value="Preview">Preview</option>
                                                <option value="Download">Download</option>
                                                <option value="Viewer">Viewer</option>
                                                <option value="Editor">Editor</option>
                                            </select>
                                            @error('share_by_email_role')
                                                <div class="text-danger fs-7 mt-1">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <div class="col-md-6">
                                            <select wire:model.live="share_by_email_group" name="user_group"
                                                id="share_to_user_group" class="form-select form-select-solid">
                                                <option value="">User group</option>
                                                @foreach ($user_groups as $group)
                                                    <option value="{{ $group->id }}">{{ $group->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="row mt-5">
                                        <div class="col-md-6">
                                            <label class="form-check form-switch form-check-custom form-check-solid">
                                                <input class="form-check-input" type="checkbox"
                                                    wire:model.live="share_by_email_expiration" />
                                                <span class="form-check-label">Expiration</span>
                                            </label>
                                        </div>
                                        <div class="col-md-6">
                                            @if ($share_by_email_expiration)
                                                <x-datetime-picker wire:model.live="share_by_email_expires_at" id="share_by_email_expires_at" placeholder="Expiration date & time" required />
                                                @error('share_by_email_expires_at')
                                                    <div class="text-danger fs-7 mt-1">{{ $message }}</div>
                                                @enderror
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer flex-center">
                        <button type="reset" id="kt_modal_share_file_cancel" data-bs-dismiss="modal"
                            class="btn btn-light me-3">Cancel</button>
                        {{-- <button type="submit" wire:click="share_by_email" class="btn btn-primary">
                        Share
                    </button> --}}
                        <button type="submit" id="kt_modal_share_file_submit" class="btn btn-primary">
                            <span class="indicator-label">Share</span>
                            <span class="indicator-progress">Please wait...
                                <span class="spinner-border spinner-border-sm align-middle ms-2"></span></span>
                        </button>
                    </div>
                </form>

                <hr>

                <div class="modal-body pt-10 pb-15 px-lg-17">
                    <div class="mw-lg-600px mx-auto">
                        <div class="mb-10">
                            <h4 class="fs-5 fw-semibold text-gray-800">Share by link</h4>

                            <div class="row mt-5">
                                <div class="col-md-4">
                                    <label class="form-check form-switch form-check-custom form-check-solid">
                                        <input wire:model.live="share_by_link" class="form-check-input"
                                            type="checkbox" />
                                        <span class="form-check-label">Public link</span>
                                    </label>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-check form-switch form-check-custom form-check-solid">
                                        <input wire:model.live="share_by_link_expiration" class="form-check-input"
                                            type="checkbox" />
                                        <span class="form-check-label">Expiration</span>
                                    </label>
                                </div>
                                <div class="col-md-4">
                                    @if ($share_by_link_expiration)
                                        <x-datetime-picker wire:model.live="share_by_link_expires_at" placeholder="Expiration date & time" required />
                                        @error('share_by_link_expires_at')
                                            <div class="text-danger fs-7 mt-1">{{ $message }}</div>
                                        @enderror
                                    @endif
                                </div>
                            </div>
                            @if (session()->has('success'))
                                <div class="alert alert-success py-3 mt-5 mb-0">{{ session('success') }}</div>
                            @endif
                            @if (session()->has('error'))
                                <div class="alert alert-danger py-3 mt-3 mb-0">{{ session('error') }}</div>
                            @endif

                            @if ($share_by_link && ($share_by_link_token || $share_by_link_id))
                                @php($publicShareUrl = route('public.share.files', $share_by_link_token ?: $share_by_link_id))
                                <div class="row g-3 mt-5 align-items-center">
                                    <div class="col-md-8 d-flex gap-2">
                                        <input id="kt_share_earn_link_input" type="text" readonly
                                            class="form-control form-control-solid flex-grow-1"
                                            value="{{ $publicShareUrl }}" />
                                        <button type="button" id="kt_share_earn_link_copy_button"
                                            class="btn btn-light fw-bold flex-shrink-0"
                                            onclick="navigator.clipboard?.writeText(document.getElementById('kt_share_earn_link_input').value); this.textContent='Copied!'; setTimeout(() => this.textContent='Copy Link', 1500);">Copy Link</button>
                                    </div>
                                    <div class="col-md-4">
                                        <select wire:model.live="share_by_link_role" id="share_by_link_role"
                                            class="form-select form-select-solid" required>
                                            <option value="Preview">Preview</option>
                                            <option value="Download">Download</option>
                                            <option value="Viewer">Viewer</option>
                                            <option value="Editor">Editor</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="text-muted fs-7 mt-3">Public link aktif. Toggle "Public link" off untuk revoke.</div>
                            @endif
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <div class="modal fade" id="kt_modal_approval" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mw-650px">
            <div class="modal-content">
                <div class="modal-header" id="kt_modal_approval_header">
                    <h2>Approval workflow for "{{ $file->name }}"</h2>
                    <div class="btn btn-sm btn-icon btn-active-color-primary" data-bs-dismiss="modal">
                        <i class="ki-duotone ki-cross fs-1">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                    </div>
                </div>

                <form wire:submit.prevent="start_approval">

                    <div class="modal-body py-10 px-lg-17">
                        <div class="scroll-y me-n7 pe-7" id="kt_modal_approval_scroll" data-kt-scroll="true"
                            data-kt-scroll-activate="{default: false, lg: true}" data-kt-scroll-max-height="auto"
                            data-kt-scroll-dependencies="#kt_modal_approval_header"
                            data-kt-scroll-wrappers="#kt_modal_approval_scroll" data-kt-scroll-offset="300px">

                            <div class="d-flex flex-column mb-5 fv-row">
                                <label class="fs-5 fw-semibold mb-2">Resolution / Instructions</label>
                                <textarea class="form-control form-control-solid" rows="3" wire:model="approval_resolution" placeholder="Instruksi untuk approver (opsional)"></textarea>
                            </div>

                            <div class="d-flex flex-column mb-10 fv-row">
                                <h4 class="fs-5 fw-semibold text-gray-800">Approver Emails</h4>
                                <div class="d-flex flex-column mb-2 fv-row">
                                    <input type="text" class="form-control form-control-solid"
                                        wire:model="approval_invited_emails" placeholder="email1@company.com, email2@company.com" required />
                                    <div class="text-muted fs-7 mt-2">Pisahkan dengan koma. Workflow dibuat berurutan (serial) dan task pertama langsung aktif.</div>
                                </div>
                            </div>
                            <div class="mb-10">
                                <div class="mb-3">
                                    <label class="d-flex align-items-center fs-5 fw-semibold">
                                        <span class="required">After successfull workflow</span>
                                        <span class="ms-1" data-bs-toggle="tooltip"
                                            title="Your billing numbers will be calculated based on your API method">
                                            <i class="ki-duotone ki-information-5 text-gray-500 fs-6">
                                                <span class="path1"></span>
                                                <span class="path2"></span>
                                                <span class="path3"></span>
                                            </i>
                                        </span>
                                    </label>
                                    <div class="fs-7 fw-semibold text-muted">If you need more info, please check
                                        workflow
                                        documentation</div>
                                </div>
                                <div class="fv-row">
                                    <div class="btn-group w-100" data-kt-buttons="true"
                                        data-kt-buttons-target="[data-kt-button]">
                                        <label class="btn btn-outline btn-active-success btn-color-muted"
                                            data-kt-button="true">
                                            <input class="btn-check" type="radio" name="method" value="1" />
                                            Move</label>
                                        <label class="btn btn-outline btn-active-success btn-color-muted active"
                                            data-kt-button="true">
                                            <input class="btn-check" type="radio" name="method" value="2" />
                                            Do nothing</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer flex-center flex-wrap gap-2">
                        <button type="reset" id="kt_modal_approval_cancel"
                            class="btn btn-light me-3">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <span class="indicator-label">Start</span>
                        </button>
                    </div>

                </form>


            </div>
        </div>
    </div>

    <div class="modal fade" id="kt_modal_automate_approval" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title">Approval workflow for "{{ $file->name }}"</h3>

                        <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal"
                            aria-label="Close">
                            <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span
                                    class="path2"></span></i>
                        </div>
                </div>

                {{-- {!! Form::open(['route' => ['mail.approval-folder'], 'method' => 'post']) !!}
                {!! Form::hidden('curent_link', Request::url()) !!} --}}

                <div class="modal-body">

                    <div class="mb-10">
                        <div class="mb-3">
                            <div class="fs-7 fw-semibold text-muted">Automatically sends any file uploaded to
                                this folder to a predefined approval or e-signing workflow.</div>
                        </div>
                        <div class="fv-row">
                            <input type="hidden" name="id" class="form-control" id="modal_folder_id" />
                            <div class="btn-group w-100" data-kt-buttons="true"
                                data-kt-buttons-target="[data-kt-button]">
                                <label class="btn btn-outline btn-active-success btn-color-muted active"
                                    data-kt-button="true">
                                    <input class="btn-check resolution_status_radio" type="radio"
                                        name="resolution_status" checked="checked" value="Auto" />Auto
                                    (inherit)
                                </label>
                                <label class="btn btn-outline btn-active-success btn-color-muted"
                                    data-kt-button="true">
                                    <input class="btn-check resolution_status_radio" type="radio"
                                        name="resolution_status" onclick="resolutionStatusRadio()"
                                        value="Active" />Active
                                </label>
                                <label class="btn btn-outline btn-active-success btn-color-muted"
                                    data-kt-button="true">
                                    <input class="btn-check resolution_status_radio" type="radio"
                                        name="resolution_status" value="Inactive" />Inactive
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="fade" id="modal_form_resolution">
                        <div class="d-flex flex-column mb-5 fv-row">
                            <label class="fs-5 fw-semibold mb-2">Resolution</label>
                            <textarea class="form-control" rows="3" name="resolution" placeholder=""></textarea>
                        </div>

                        <div class="d-flex flex-column fv-row">
                            <h4 class="fs-5 fw-semibold text-gray-800">Email</h4>
                            <div class="d-flex flex-column mb-10 fv-row">
                                <select name="email" id="share_to_email" data-control="select2"
                                    data-hide-search="true" data-placeholder="Select a email..." class="form-select">
                                    <option value="">Select a Email...</option>
                                    <option value="hubungi.yogi@gmail.com">hubungi.yogi@gmail.com</option>
                                    <option value="noreply.dev.std@gmail.com">noreply.dev.std@gmail.com
                                    </option>
                                    <option value="1">a@company.com</option>
                                    <option value="2">b@company.com</option>
                                    <option value="3">c@company.com</option>
                                    <option value="4">d@company.com</option>
                                </select>
                            </div>
                        </div>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Create</button>
                </div>

                {{-- {!! Form::close() !!} --}}

            </div>
        </div>
    </div>


    <div wire:ignore.self class="modal fade" id="kt_modal_e_sign" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mw-650px">
            <div class="modal-content">
                <div class="modal-header" id="kt_modal_e_sign_header">
                    <h2>E-Sign for "{{ $file->name }}"</h2>
                    <div class="btn btn-sm btn-icon btn-active-color-primary" data-bs-dismiss="modal">
                        <i class="ki-duotone ki-cross fs-1">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                    </div>
                </div>

                {{-- <form wire:submit.prevent="start_approval"> --}}

                <div class="modal-body py-10 px-lg-17">
                    <div class="scroll-y me-n7 pe-7" id="kt_modal_e_sign_scroll" data-kt-scroll="true"
                        data-kt-scroll-activate="{default: false, lg: true}" data-kt-scroll-max-height="auto"
                        data-kt-scroll-dependencies="#kt_modal_e_sign_header"
                        data-kt-scroll-wrappers="#kt_modal_e_sign_scroll" data-kt-scroll-offset="300px">

                        <div class="d-flex flex-column mb-5 fv-row">
                            <label class="fs-5 fw-semibold mb-2">X coordinate <br><small style="color: grey;">Use
                                    <a href="https://app.pdf.co/pdf-edit-add-helper" target="_blank">PDF.co PDF
                                        Edit Add Helper</a> to get or measure pdf coordinates.</small></label>
                            <input type="number" class="form-control form-control-solid"
                                wire:model="esign_x"></input>
                        </div>

                        <div class="d-flex flex-column mb-5 fv-row">
                            <label class="fs-5 fw-semibold mb-2">Y coordinate <br><small style="color: grey;">Use
                                    <a href="https://app.pdf.co/pdf-edit-add-helper" target="_blank">PDF.co PDF
                                        Edit Add Helper</a> to get or measure pdf coordinates.</small></label>
                            <input type="number" class="form-control form-control-solid"
                                wire:model="esign_y"></input>
                        </div>

                        <div class="mb-10">
                            <div class="d-flex flex-column mb-5 fv-row">
                                <label class="form-check form-switch form-check-custom form-check-solid">
                                    <input class="form-check-input" type="checkbox"
                                        wire:model.live="esign_signature_option" />
                                    <span class="form-check-label">Use new signature file?</span>
                                </label>
                            </div>

                            @if ($esign_signature_option)
                                <div class="d-flex flex-column mb-5 fv-row">
                                    <span class="form-check-label">Use
                                        <a href="https://www.signwell.com/online-signature/draw/"
                                            target="_blank">Signwell</a> to draw and save your signature</span>
                                    <input type="file" class="form-control form-control-solid"
                                        wire:model.live="esign_signature_file"
                                        accept="image/png, image/gif, image/jpeg"></input>
                                </div>
                            @endif

                        </div>
                    </div>
                </div>
                <div class="modal-footer flex-center">
                    <button data-bs-dismiss="modal" class="btn btn-light me-3">Cancel</button>
                    <button wire:click="eSignPDFCo" class="btn btn-primary">
                        <span class="indicator-label">Start</span>
                    </button>
                </div>

                {{-- </form> --}}


            </div>
        </div>
    </div>

</div>


@push('scripts')
    <script>
        Livewire.on('clearEmailInput', () => {
            $('input#invited_emails').val('').focus()
        })

        document.getElementById("myLocalDate").min = "2006-05-05T16:15:23";


        PSPDFKit.load({
                container: "#pspdfkit",
                document: "document.pdf" // Add the path to your document here.
            })
            .then(function(instance) {
                console.log("PSPDFKit loaded", instance);
            })
            .catch(function(error) {
                console.error(error.message);
            });


        // send to iframe
        var button = document.querySelector("#sendPdfBase64");

        function sendPdfBase64() {
            alert('aa');
            const pdfBase64 = document.querySelector("#pdfBase64").value;
            const iframe = document.querySelector("iframe");
            iframe.contentWindow.postMessage(pdfBase64, "*");
        }

        button.addEventListener("click", sendPdfBase64);
    </script>
@endpush
