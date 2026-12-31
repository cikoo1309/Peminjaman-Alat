@props(['name', 'id' => null, 'disabled' => false, 'tone' => 'indigo'])

@php
    $groupId = $id ?? 'otp_'.str_replace(['[', ']'], '_', $name).'_'.uniqid();
    $focusClass = $tone === 'violet'
        ? 'focus:border-violet-500 focus:ring-violet-500'
        : 'focus:border-indigo-500 focus:ring-indigo-500';
@endphp

<div class="otp-group" data-otp-group="{{ $groupId }}">
    <input type="hidden" name="{{ $name }}" id="{{ $groupId }}_hidden" value="{{ old($name) }}">
    <div class="grid grid-cols-6 gap-2 max-w-xs">
        @for ($i = 0; $i < 6; $i++)
            <input type="text"
                   maxlength="1"
                   autocomplete="off"
                   inputmode="text"
                   aria-label="Karakter kode ke-{{ $i + 1 }}"
                   @disabled($disabled)
                   data-otp-index="{{ $i }}"
                   class="otp-box h-12 w-full rounded-lg border-2 border-slate-300 bg-white text-center font-mono text-xl font-bold uppercase text-slate-900 shadow-2xs transition focus:outline-none focus:ring-2 {{ $focusClass }} disabled:bg-slate-100 disabled:border-dashed disabled:text-slate-400 disabled:cursor-not-allowed">
        @endfor
    </div>
</div>

@pushOnce('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-otp-group]').forEach((group) => {
            const hidden = group.querySelector('input[type="hidden"]');
            const boxes = Array.from(group.querySelectorAll('.otp-box'));

            const syncHidden = () => {
                hidden.value = boxes.map((b) => (b.value || '').toUpperCase().replace(/[^A-Z0-9]/g, '')).join('');
            };

            if (hidden.value) {
                const chars = hidden.value.toUpperCase().slice(0, 6).split('');
                boxes.forEach((b, i) => { b.value = chars[i] || ''; });
            }

            boxes.forEach((box, idx) => {
                box.addEventListener('input', () => {
                    const cleaned = box.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
                    box.value = cleaned.slice(-1);
                    syncHidden();
                    if (box.value && idx < boxes.length - 1) {
                        boxes[idx + 1].focus();
                    }
                });

                box.addEventListener('keydown', (e) => {
                    if (e.key === 'Backspace' && !box.value && idx > 0) {
                        boxes[idx - 1].focus();
                    }
                });

                box.addEventListener('paste', (e) => {
                    e.preventDefault();
                    const pasted = (e.clipboardData || window.clipboardData)
                        .getData('text')
                        .toUpperCase()
                        .replace(/[^A-Z0-9]/g, '')
                        .slice(0, 6);
                    pasted.split('').forEach((ch, i) => {
                        if (boxes[i]) {
                            boxes[i].value = ch;
                        }
                    });
                    syncHidden();
                    const nextIdx = Math.min(pasted.length, boxes.length - 1);
                    boxes[nextIdx].focus();
                });
            });
        });
    });
</script>
@endPushOnce
