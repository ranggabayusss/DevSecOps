<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Log — Unknown Rider</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
    <div class="max-w-6xl mx-auto px-4 py-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold">Audit Log Aktivitas</h1>
                <p class="text-sm text-slate-400">Catatan aktivitas keamanan dan perubahan data (read-only).</p>
            </div>
            <a href="{{ route('admin.dashboard') }}" class="px-4 py-2 rounded bg-slate-800 hover:bg-slate-700 text-sm">
                Kembali ke Admin
            </a>
        </div>

        <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="mb-6 flex gap-2">
            <label for="activity-filter" class="sr-only">Filter kode aktivitas</label>
            <input
                id="activity-filter"
                type="text"
                name="activity"
                value="{{ $activity }}"
                placeholder="Filter kode aktivitas (mis. auth.login, member.role)"
                class="w-full max-w-md rounded bg-slate-900 border border-slate-700 px-3 py-2 text-sm text-slate-100"
            >
            <button type="submit" class="px-4 py-2 rounded bg-amber-500 text-slate-950 font-semibold text-sm hover:bg-amber-400">
                Filter
            </button>
        </form>

        <div class="overflow-x-auto rounded-lg border border-slate-800 bg-slate-900">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-800/70 text-slate-300">
                    <tr>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Aktor</th>
                        <th class="px-4 py-3">Aktivitas</th>
                        <th class="px-4 py-3">Deskripsi</th>
                        <th class="px-4 py-3">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-400">
                                {{ $log->created_at?->format('Y-m-d H:i:s') ?? '-' }}
                            </td>
                            <td class="px-4 py-3">
                                {{ $log->user?->email ?? ('User #'.($log->user_id ?? '-')) }}
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-amber-400">
                                {{ $log->activity }}
                            </td>
                            <td class="px-4 py-3 text-slate-300">
                                {{ $log->description ?? '-' }}
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-400">
                                {{ $log->ip_address ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-slate-400">
                                Belum ada catatan audit log.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $logs->links() }}
        </div>
    </div>
</body>
</html>
