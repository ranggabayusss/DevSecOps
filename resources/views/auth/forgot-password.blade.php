<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password — Unknown Rider</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md rounded-xl border border-slate-800 bg-slate-900 p-6">
        <h1 class="text-xl font-bold mb-2">Lupa Password</h1>
        <p class="text-sm text-slate-400 mb-4">Masukkan email Anda untuk menerima tautan reset password.</p>

        @if (session('status'))
            <div class="mb-4 rounded bg-emerald-900/50 border border-emerald-700 p-3 text-sm text-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-sm mb-1">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required
                    class="w-full rounded bg-slate-950 border border-slate-700 px-3 py-2 text-sm">
                @error('email')
                    <p class="text-xs text-rose-400 mt-1">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="w-full py-2 rounded bg-amber-500 text-slate-950 font-semibold text-sm">
                Kirim Tautan Reset
            </button>
        </form>
    </div>
</body>
</html>
