<div class="d-flex flex-column flex-column-fluid">
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div id="kt_app_toolbar_container" class="app-container container-xxl d-flex flex-stack flex-wrap gap-3">
            <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                <h1 class="page-heading text-gray-900 fw-bold fs-3 my-0">My Tasks</h1>
            </div>
            <div class="d-flex flex-wrap gap-2 w-100 w-sm-auto">
                <button wire:click="$set('tab', 'pending')"
                    class="btn btn-sm {{ $tab === 'pending' ? 'btn-primary' : 'btn-light' }}">
                    Pending ({{ count($pendingTasks) }})
                </button>
                <button wire:click="$set('tab', 'completed')"
                    class="btn btn-sm {{ $tab === 'completed' ? 'btn-primary' : 'btn-light' }}">
                    Completed ({{ count($completedTasks) }})
                </button>
            </div>
        </div>
    </div>

    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container" class="app-container container-xxl">
            @if (session()->has('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <div class="card">
                <div class="card-body py-5">
                    @if ($tab === 'pending')
                        <div class="mb-4">
                            <input type="text" wire:model="comment" class="form-control form-control-solid"
                                placeholder="Optional comment for your decision..." />
                        </div>
                        <div class="table-responsive">
                        <table class="table align-middle table-row-dashed fs-6 gy-4">
                            <thead>
                                <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                                    <th>Document</th>
                                    <th>Step</th>
                                    <th>Type</th>
                                    <th>Due</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($pendingTasks as $task)
                                    <tr>
                                        <td>
                                            @if ($task->instance?->file)
                                                <a href="{{ route('file.index', ['uuid' => $task->instance->file_id]) }}"
                                                    class="fw-bold text-gray-800 text-hover-primary">
                                                    {{ $task->instance->file->name }}
                                                </a>
                                            @else
                                                (deleted file)
                                            @endif
                                        </td>
                                        <td>{{ $task->step_name }} (#{{ $task->step_order }})</td>
                                        <td><span class="badge badge-light-primary">{{ $task->action_type }}</span></td>
                                        <td>{{ $task->due_at ? $task->due_at->format('Y-m-d') : '-' }}</td>
                                        <td class="text-end">
                                            @if ($task->action_type === 'acknowledgement')
                                                <button wire:click="decide('{{ $task->id }}', 'acknowledged')"
                                                    class="btn btn-sm btn-success">Acknowledge</button>
                                            @else
                                                <button wire:click="decide('{{ $task->id }}', 'approved')"
                                                    class="btn btn-sm btn-success me-2">Approve</button>
                                                <button wire:click="decide('{{ $task->id }}', 'rejected')"
                                                    class="btn btn-sm btn-danger">Reject</button>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-10">No pending tasks.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                        </div>
                    @else
                        <div class="table-responsive">
                        <table class="table align-middle table-row-dashed fs-6 gy-4">
                            <thead>
                                <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                                    <th>Document</th>
                                    <th>Step</th>
                                    <th>Decision</th>
                                    <th>Comment</th>
                                    <th>Decided At</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($completedTasks as $task)
                                    <tr>
                                        <td>{{ $task->instance->file->name ?? '(deleted file)' }}</td>
                                        <td>{{ $task->step_name }}</td>
                                        <td><span class="badge badge-light-info">{{ $task->status }}</span></td>
                                        <td>{{ $task->comment ?? '-' }}</td>
                                        <td>{{ $task->decided_at ? $task->decided_at->format('Y-m-d H:i') : '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-10">No completed tasks yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
