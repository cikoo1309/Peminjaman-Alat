@props(['code' => null, 'label' => 'Kode Unik (6 Karakter)', 'copyable' => false, 'tone' => 'indigo'])

@php
    $chars = $code ? str_split(str_pad(strtoupper($code), 6, ' ')) : array_fill(0, 6, '');
    $borderTone = match ($tone) {
        'violet' => 'border-violet-300 bg-violet-50 text-violet-900',
        'emerald' => 'border-emerald-300 bg-emerald-50 text-emerald-900',
        'empty' => 'border-dashed border-slate-300 bg-slate-50 text-slate-300',
        default => 'border-indigo-300 bg-indigo-50 text-indigo-900',
    };
@endphp

<div {{ $attributes->merge(['class' => 'space-y-2']) }}>
    <div class="flex items-center justify-between gap-2">
        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $label }}</span>
        @if ($copyable && $code)
            <button type="button"
                    onclick="copyCode('{{ $code }}', this)"
                    class="inline-flex items-center gap-1 rounded-md border border-slate-300 bg-white px-2 py-0.5 text-[11px] font-medium text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer">
                Salin Kode
            </button>
        @endif
    </div>
    <div class="grid grid-cols-6 gap-2 max-w-xs">
        @foreach ($chars as $char)
            <div class="h-12 rounded-lg border-2 flex items-center justify-center font-mono text-xl font-bold select-all {{ $code ? $borderTone : 'border-dashed border-slate-300 bg-slate-50 text-slate-300' }}">
                {{ $code ? $char : '·' }}
            </div>
        @endforeach
    </div>
</div>
