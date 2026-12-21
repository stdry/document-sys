@props([
    'placeholder' => 'Select date',
    'altFormat' => 'd M Y',
    'dateFormat' => 'Y-m-d',
])

<div
    wire:ignore
    x-data="{
        picker: null,
        init() {
            if (typeof flatpickr === 'undefined') return;
            this.picker = flatpickr(this.$refs.input, {
                dateFormat: @js($dateFormat),
                altInput: true,
                altFormat: @js($altFormat),
                allowInput: true,
                onChange: (selectedDates, dateStr) => {
                    this.$refs.input.value = dateStr;
                    this.$refs.input.dispatchEvent(new Event('input', { bubbles: true }));
                    this.$refs.input.dispatchEvent(new Event('change', { bubbles: true }));
                },
            });
        }
    }"
>
    <input
        x-ref="input"
        type="text"
        placeholder="{{ $placeholder }}"
        {{ $attributes->merge(['class' => 'form-control form-control-solid']) }}
    />
</div>
