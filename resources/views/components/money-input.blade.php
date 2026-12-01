{{--
    Rupiah amount field: shows "1.500.000" while typing, sends a whole number (or null) to Livewire.
    Usage: <x-money-input wire:model="amount" />  (.live works too: <x-money-input wire:model.live="cashReceived" />)
--}}
@php
    $wireModel = $attributes->wire('model');
    $live = $wireModel->hasModifier('live');
@endphp

<div class="relative" x-data="{
        value: $wire.entangle(@js($wireModel->value())){{ $live ? '.live' : '' }},
        fmt(v) { return (v === null || v === '' || isNaN(v)) ? '' : Number(v).toLocaleString('id-ID', { maximumFractionDigits: 0 }); },
        onInput(e) {
            const el = e.target;
            // Keep the caret after the same number of digits once dots are re-inserted.
            const digitsBeforeCaret = el.value.slice(0, el.selectionStart).replace(/\D/g, '').length;
            const digits = el.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
            this.value = digits === '' ? null : Number(digits);
            el.value = this.fmt(this.value);
            let pos = 0, seen = 0;
            while (pos < el.value.length && seen < digitsBeforeCaret) { if (/\d/.test(el.value[pos])) seen++; pos++; }
            el.setSelectionRange(pos, pos);
        },
     }">
    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-gray-500">Rp</span>
    <input type="text" inputmode="numeric" autocomplete="off"
           :value="fmt(value)" @input="onInput($event)"
           {{ $attributes->whereDoesntStartWith('wire:model')->merge(['class' => 'block w-full pl-10 border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 tabular-nums']) }}>
</div>
