<x-layouts.dasar title="Login Staf">
    <div class="flex min-h-screen items-center justify-center px-4">
        <div class="w-full max-w-sm">
            <div class="mb-6 text-center">
                <img src="{{ asset('images/logo-192.png') }}" alt="Logo Auto Look" class="mx-auto mb-3 h-24 w-24 rounded-full bg-white shadow-sm ring-1 ring-slate-200">
                <h1 class="text-xl font-bold">Panel Staf Auto Look</h1>
                <p class="text-sm text-slate-500">Masuk untuk update progres mobil</p>
            </div>
            <form method="POST" action="{{ route('login') }}" class="card space-y-4">
                @csrf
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
                <button class="btn-primary w-full">Masuk</button>
            </form>
            <p class="mt-4 text-center text-sm"><a href="{{ route('customer.form') }}" class="text-brand-700 hover:underline">&larr; Halaman cek progres customer</a></p>
        </div>
    </div>
</x-layouts.dasar>
