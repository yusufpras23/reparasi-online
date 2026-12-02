<x-layouts.dasar title="Login Staf">
    <div class="relative flex min-h-screen items-center justify-center overflow-hidden bg-[#f4f6fb] px-5 py-10">
        <div class="bg-hero fade-bawah absolute inset-x-0 top-0 h-[70vh]"></div>
        <div class="pointer-events-none absolute -top-32 right-10 h-96 w-96 rounded-full bg-indigo-400/30 blur-3xl"></div>

        <div class="relative w-full max-w-sm">
            <div class="mb-6 flex items-center justify-center gap-3 text-white">
                <img src="{{ asset('images/logo-192.png') }}" alt="Logo Auto Look" class="h-14 w-14 rounded-full bg-white shadow-lg ring-4 ring-white/20">
                <div class="text-left leading-tight">
                    <p class="text-lg font-bold">Auto Look</p>
                    <p class="text-sm text-white/70">Panel Staf Bengkel</p>
                </div>
            </div>
            <form method="POST" action="{{ route('login') }}" class="space-y-4 rounded-[28px] bg-white p-6 shadow-[0_20px_60px_-20px_rgba(0,26,93,0.40)]">
                @csrf
                <div>
                    <h1 class="text-xl font-bold">Masuk</h1>
                    <p class="text-sm text-slate-500">Masuk untuk update progres mobil</p>
                </div>
                <x-flash />
                <div>
                    <label class="label" for="username">Username</label>
                    <input id="username" name="username" value="{{ old('username') }}" class="input" autocomplete="username" autocapitalize="none" required autofocus>
                </div>
                <div>
                    <label class="label" for="password">Password</label>
                    <input id="password" type="password" name="password" class="input" autocomplete="current-password" required>
                </div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="ingat" value="1" class="rounded"> Ingat saya di HP ini</label>
                <button class="btn-primary w-full !py-3">Masuk</button>
            </form>
            <p class="mt-5 text-center text-sm"><a href="{{ route('customer.form') }}" class="text-brand-700 hover:underline">&larr; Halaman cek progres customer</a></p>
        </div>
    </div>
</x-layouts.dasar>
