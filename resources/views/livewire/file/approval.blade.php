<div class="d-flex flex-column flex-root" id="kt_app_root">
    <div class="d-flex flex-column flex-column-fluid">
        <div class="scroll-y flex-column-fluid px-10 py-10" data-kt-scroll="true" data-kt-scroll-activate="true"
            data-kt-scroll-height="auto" data-kt-scroll-dependencies="#kt_app_header_nav" data-kt-scroll-offset="5px"
            data-kt-scroll-save-state="true"
            style="background-color:#D5D9E2; --kt-scrollbar-color: #d9d0cc; --kt-scrollbar-hover-color: #d9d0cc">

            <div style="background-color:#ffffff; padding: 45px 0 34px 0; border-radius: 24px; margin:40px auto; max-width: 760px;">
                <div style="padding: 0 40px;">
                    <p style="color:#181C32; font-size: 28px; font-weight:700; line-height:1.4; margin-bottom:18px">
                        Document Approval
                    </p>

                    @if (session()->has('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if (session()->has('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    <div class="mb-6">
                        <div class="text-muted fs-7">Document</div>
                        <div class="fw-bold fs-4">{{ $file->name }}</div>
                        <div class="text-muted mt-2">Location: {{ $file->folder?->name ?? '-' }}</div>
                        <div class="text-muted">Status file: {{ $file->approval_status ?? 'Pending' }}</div>
                    </div>

                    @if ($instance)
                        <div class="mb-6 p-4 bg-light rounded">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="fw-semibold">Workflow: {{ ucfirst($instance->type) }}</div>
                                <span class="badge {{ $instance->status === 'approved' ? 'badge-light-success' : ($instance->status === 'rejected' ? 'badge-light-danger' : 'badge-light-warning') }}">
                                    {{ str_replace('_', ' ', ucfirst($instance->status)) }}
                                </span>
                            </div>
                            @if ($instance->summary)
                                <div class="text-muted"><strong>Resolution:</strong> {{ $instance->summary }}</div>
                            @endif
                            <div class="text-muted fs-7 mt-1">Started by: {{ $instance->starter?->name ?? '-' }}</div>
                        </div>

                        <div class="mb-8">
                            <h4 class="fw-bold mb-4">Approval Steps</h4>
                            <div class="table-responsive">
                                <table class="table table-row-bordered align-middle">
                                    <thead>
                                        <tr class="text-muted fw-semibold fs-7">
                                            <th>Step</th>
                                            <th>Assignee</th>
                                            <th>Status</th>
                                            <th>Comment</th>
                                            <th>Decided At</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($tasks as $task)
                                            <tr>
                                                <td>{{ $task->step_order }}. {{ $task->step_name }}</td>
                                                <td>{{ $task->assignee_email ?: ($task->assignee?->email ?? '-') }}</td>
                                                <td>
                                                    <span class="badge {{ $task->status === 'approved' ? 'badge-light-success' : ($task->status === 'rejected' ? 'badge-light-danger' : ($task->status === 'pending' ? 'badge-light-warning' : 'badge-light')) }}">
                                                        {{ ucfirst($task->status) }}
                                                    </span>
                                                </td>
                                                <td>{{ $task->comment ?: '-' }}</td>
                                                <td>{{ $task->decided_at?->format('Y-m-d H:i') ?: '-' }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="5" class="text-muted">No workflow tasks.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        @if ($myTask)
                            <div class="border rounded p-5">
                                <h4 class="fw-bold mb-3">Your Decision</h4>
                                <p class="text-muted mb-4">Task: {{ $myTask->step_name }} ({{ $myTask->assignee_email }})</p>
                                <div class="mb-4">
                                    <label class="form-label">Comment (optional)</label>
                                    <textarea wire:model.defer="comment" class="form-control form-control-solid" rows="4" placeholder="Type your comment..."></textarea>
                                </div>
                                <div class="d-flex gap-3">
                                    <button type="button" wire:click="decide('approved')" class="btn btn-success">Approve</button>
                                    <button type="button" wire:click="decide('rejected')" class="btn btn-danger">Reject</button>
                                </div>
                            </div>
                        @elseif($instance->status === 'in_progress')
                            <div class="alert alert-warning mb-0">
                                Login dengan akun yang ditugaskan untuk memproses approval ini, atau task Anda belum aktif/sudah diproses.
                            </div>
                        @else
                            <div class="alert alert-secondary mb-0">
                                Workflow sudah selesai ({{ $instance->status }}).
                            </div>
                        @endif
                    @else
                        <div class="alert alert-info mb-0">
                            Belum ada workflow approval untuk file ini.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
