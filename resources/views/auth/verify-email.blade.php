<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Email — Unknown Rider</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md rounded-xl border border-slate-800 bg-slate-900 p-6">
        <h1 class="text-xl font-bold mb-2">Verifikasi Email</h1>
        <p class="text-sm text-slate-400 mb-4">
            Silakan periksa kotak masuk email Anda dan klik tautan verifikasi yang kami kirimkan.
        </p>

        @if (session('status'))
            <div class="mb-4 rounded bg-emerald-900/50 border border-emerald-700 p-3 text-sm text-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="w-full py-2 rounded bg-amber-500 text-slate-950 font-semibold text-sm">
                Kirim Ulang Email Verifikasi
            </button>
        </form>
    </div>
</body>
</html>
