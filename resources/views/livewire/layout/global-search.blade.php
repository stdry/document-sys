<div class="d-flex align-items-stretch w-100 w-lg-auto" x-data @keydown.escape.window="$wire.set('q','')">
    <div class="d-flex align-items-center position-relative w-100">
        <form wire:submit.prevent="goToSearch" class="d-flex align-items-center gap-2 w-100">
            <div class="position-relative flex-grow-1 flex-lg-grow-0 w-100 w-lg-400px">
                <i class="ki-duotone ki-magnifier fs-3 text-gray-500 position-absolute top-50 translate-middle ms-6">
                    <span class="path1"></span>
                    <span class="path2"></span>
                </i>
                <input
                    type="text"
                    class="form-control form-control-solid ps-10"
                    wire:model.live.debounce.300ms="q"
                    name="q"
                    autocomplete="off"
                    placeholder="Search files or folders..."
                >
                @if(strlen(trim($q)) >= 2)
                    <div class="position-absolute w-100 bg-white shadow-sm rounded border mt-2 p-3" style="z-index: 1050; max-height: 420px; overflow:auto;">
                        @php($results = $this->results)
                        @if(($results['folders']->count() + $results['files']->count()) === 0)
                            <div class="text-muted fs-7 px-2 py-2">No results for "{{ $q }}"</div>
                        @else
                            @if($results['folders']->count())
                                <div class="fw-bold fs-8 text-gray-600 text-uppercase px-2 mb-2">Folders</div>
                                @foreach($results['folders'] as $folder)
                                    <a href="{{ route('folder.index', ['uuid' => $folder->id]) }}" class="d-flex align-items-center px-2 py-2 rounded text-gray-800 text-hover-primary">
                                        <i class="ki-duotone ki-folder fs-4 me-2"><span class="path1"></span><span class="path2"></span></i>
                                        <span class="text-truncate">{{ $folder->name }}</span>
                                    </a>
                                @endforeach
                            @endif
                            @if($results['files']->count())
                                <div class="fw-bold fs-8 text-gray-600 text-uppercase px-2 mt-3 mb-2">Files</div>
                                @foreach($results['files'] as $file)
                                    <a href="{{ route('file.index', ['uuid' => $file->id]) }}" class="d-flex align-items-center px-2 py-2 rounded text-gray-800 text-hover-primary">
                                        <i class="ki-duotone ki-file fs-4 me-2"><span class="path1"></span><span class="path2"></span></i>
                                        <span class="text-truncate">{{ $file->name }}</span>
                                    </a>
                                @endforeach
                            @endif
                            <div class="separator my-2"></div>
                            <button type="submit" class="btn btn-sm btn-light-primary w-100">See all results ({{ $results['total'] }})</button>
                        @endif
                    </div>
                @endif
            </div>
            <button type="submit" class="btn btn-primary d-none d-md-inline-flex">Search</button>
            <button type="submit" class="btn btn-icon btn-primary d-inline-flex d-md-none" aria-label="Search">
                <i class="ki-duotone ki-magnifier fs-3 text-white"><span class="path1"></span><span class="path2"></span></i>
            </button>
        </form>
    </div>
</div>
