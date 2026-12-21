@props([
    'placeholder' => 'Select date & time',
    'altFormat' => 'd M Y H:i',
    'dateFormat' => 'Y-m-d\\TH:i',
    'value' => null,
    'minDate' => null,
    'maxDate' => null,
    'allowClear' => true,
    'minuteIncrement' => 5,
])

@php
    $wireModel = $attributes->wire('model');
    $wireModelName = $wireModel ? $wireModel->value() : null;
@endphp

<div
    wire:ignore
    x-data="{
        picker: null,
        value: @js($value),
        get wireModelName() { return @js($wireModelName); },
        get livewireValue() {
            if (!this.wireModelName || typeof $wire === 'undefined') return this.value;
            return $wire.get(this.wireModelName);
        },
        init() {
            if (typeof flatpickr === 'undefined') return;
            const initial = this.livewireValue ?? this.value ?? null;
            this.value = initial;
            this.$refs.input.value = initial || '';

            this.picker = flatpickr(this.$refs.input, {
                enableTime: true,
                time_24hr: true,
                minuteIncrement: {{ (int) $minuteIncrement }},
                dateFormat: @js($dateFormat),
                altInput: true,
                altFormat: @js($altFormat),
                altInputClass: this.$refs.input.className + ' pe-10',
                allowInput: true,
                minDate: @js($minDate),
                maxDate: @js($maxDate),
                defaultDate: initial || null,
                onChange: (selectedDates, dateStr) => {
                    this.sync(dateStr || null);
                },
                onClose: () => {
                    if (!this.$refs.input.value) {
                        this.sync(null);
                    }
                }
            });

            if (this.wireModelName && typeof $wire !== 'undefined') {
                $watch('$wire.' + this.wireModelName, (newValue) => {
                    const normalized = newValue || null;
                    if ((normalized || '') === (this.value || '')) return;
                    this.value = normalized;
                    if (this.picker) this.picker.setDate(normalized, false, @js($dateFormat));
                });
            }
        },
        sync(val) {
            this.value = val;
            this.$refs.input.value = val || '';
            this.$refs.input.dispatchEvent(new Event('input', { bubbles: true }));
            this.$refs.input.dispatchEvent(new Event('change', { bubbles: true }));
        },
        clear() {
            if (this.picker) {
                this.picker.clear(); // triggers onChange -> sync(null)
            } else {
                this.sync(null);
            }
        }
    }"
    class="position-relative"
>
    <input
        x-ref="input"
        type="text"
        placeholder="{{ $placeholder }}"
        {{ $attributes->whereDoesntStartWith('wire:model')->merge(['class' => 'form-control form-control-solid']) }}
    />
    @if($allowClear)
        <button type="button" class="btn btn-sm btn-icon position-absolute end-0 top-50 translate-middle-y me-2" style="z-index:5"
            x-show="value" x-cloak x-on:click="clear()" title="Clear">
            <i class="ki-outline ki-cross fs-3 text-muted"></i>
        </button>
    @endif
</div>
