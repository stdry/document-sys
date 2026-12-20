@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'alert alert-success d-flex align-items-center p-5 mb-6']) }}>
        <div class="fw-semibold">{{ $status }}</div>
    </div>
@endif
