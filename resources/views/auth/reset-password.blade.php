<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password — Unknown Rider</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md rounded-xl border border-slate-800 bg-slate-900 p-6">
        <h1 class="text-xl font-bold mb-4">Reset Password</h1>

        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="email" class="block text-sm mb-1">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required
                    class="w-full rounded bg-slate-950 border border-slate-700 px-3 py-2 text-sm">
                @error('email')
                    <p class="text-xs text-rose-400 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm mb-1">Password Baru</label>
                <input id="password" type="password" name="password" required
                    class="w-full rounded bg-slate-950 border border-slate-700 px-3 py-2 text-sm">
                @error('password')
                    <p class="text-xs text-rose-400 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm mb-1">Konfirmasi Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required
                    class="w-full rounded bg-slate-950 border border-slate-700 px-3 py-2 text-sm">
            </div>

            <button type="submit" class="w-full py-2 rounded bg-amber-500 text-slate-950 font-semibold text-sm">
                Simpan Password Baru
            </button>
        </form>
    </div>
</body>
</html>
