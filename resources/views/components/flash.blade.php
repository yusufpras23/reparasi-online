@if (session('ok'))
    <div x-data="{ buka: true }" x-show="buka" x-init="setTimeout(() => buka = false, 5000)"
         class="mb-4 flex items-start justify-between gap-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
        <span>{{ session('ok') }}</span>
        <button type="button" @click="buka = false" class="font-bold">&times;</button>
    </div>
@endif
@if ($errors->any())
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <p class="font-semibold">Ada yang perlu diperbaiki:</p>
        <ul class="mt-1 list-disc pl-5">
            @foreach ($errors->all() as $e)
                <li>{{ $e }}</li>
            @endforeach
        </ul>
    </div>
@endif
