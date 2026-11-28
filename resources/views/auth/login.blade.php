@extends('layouts.app')

@section('title', 'Masuk - SiMeter Air')

@section('content')
<div class="mx-auto max-w-md py-8">
    <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold text-slate-900">Masuk ke SiMeter Air</h1>
            <p class="mt-1 text-sm text-slate-500">Silakan masuk sebagai User/Petugas atau Administrator</p>
        </div>

        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    placeholder="nama@airmeter.test"
                    class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none"
                >
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700">Kata Sandi</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    placeholder="••••••••"
                    class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none"
                >
            </div>

            <div class="flex items-center justify-between">
                <label class="inline-flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                    <span>Ingat saya</span>
                </label>
            </div>

            <button
                type="submit"
                class="w-full rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-700"
            >
                Masuk
            </button>
        </form>

        <div class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-4">
            <p class="text-xs font-semibold tracking-wide text-slate-600 uppercase">Akun Demo Tersedia</p>
            <div class="mt-2.5 grid grid-cols-2 gap-2">
                <button
                    type="button"
                    onclick="fillDemoAccount('user@airmeter.test', 'password')"
                    class="rounded-lg border border-sky-200 bg-white px-3 py-2 text-left text-xs transition hover:border-sky-400 hover:bg-sky-50"
                >
                    <span class="block font-semibold text-sky-700">Isi Akun User</span>
                    <span class="block truncate text-slate-500">user@airmeter.test</span>
                </button>
                <button
                    type="button"
                    onclick="fillDemoAccount('admin@airmeter.test', 'password')"
                    class="rounded-lg border border-indigo-200 bg-white px-3 py-2 text-left text-xs transition hover:border-indigo-400 hover:bg-indigo-50"
                >
                    <span class="block font-semibold text-indigo-700">Isi Akun Admin</span>
                    <span class="block truncate text-slate-500">admin@airmeter.test</span>
                </button>
            </div>
            <p class="mt-2 text-[11px] text-slate-500">Kata sandi default kedua akun demo: <code class="rounded bg-slate-200 px-1 py-0.5 text-slate-800">password</code></p>
        </div>

        <p class="mt-6 text-center text-sm text-slate-600">
            Belum punya akun?
            <a href="{{ route('register') }}" class="font-semibold text-sky-600 hover:text-sky-700">Daftar sebagai User</a>
        </p>
    </div>
</div>

@push('scripts')
<script>
    function fillDemoAccount(email, password) {
        document.getElementById('email').value = email;
        document.getElementById('password').value = password;
    }
</script>
@endpush
@endsection
