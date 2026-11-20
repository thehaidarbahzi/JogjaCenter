<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\Preference;

if (!function_exists('renderLiveOpenGraphHtml')) {
    /**
     * Renders HTML with OpenGraph and Twitter Card metadata
     * sourced live from database preferences for web crawlers and social previews.
     */
    function renderLiveOpenGraphHtml(Request $request, ?string $path = null) {
        try {
            $prefs = Preference::all()->keyBy('key');
        } catch (\Throwable $e) {
            $prefs = collect();
        }

        $appName = 'Jogja Center';
        if (isset($prefs['identitas'])) {
            $identitas = json_decode($prefs['identitas']->value, true);
            $appName = $identitas['appName'] ?? $appName;
        } elseif (isset($prefs['identitas_appName'])) {
            $appName = $prefs['identitas_appName']->value ?: $appName;
        }

        $title = "{$appName} — Portal Data Terpadu DIY";
        $description = "Portal data terpadu Pemerintah Daerah Daerah Istimewa Yogyakarta untuk mengakses dashboard dan informasi publik terkini.";
        $keywords = "data jogja, dashboard publik, pemda diy, open data jogja";

        if (isset($prefs['metadata'])) {
            $meta = json_decode($prefs['metadata']->value, true);
            $title = $meta['title'] ?? $title;
            $description = $meta['description'] ?? $description;
            $keywords = $meta['keywords'] ?? $keywords;
        } else {
            if (isset($prefs['metadata_metaTitle']) && $prefs['metadata_metaTitle']->value) {
                $title = $prefs['metadata_metaTitle']->value;
            }
            if (isset($prefs['metadata_metaDescription']) && $prefs['metadata_metaDescription']->value) {
                $description = $prefs['metadata_metaDescription']->value;
            }
            if (isset($prefs['metadata_keywords']) && $prefs['metadata_keywords']->value) {
                $keywords = $prefs['metadata_keywords']->value;
            }
        }

        $imageUrl = url('/assets/tugu.jpg');
        if (isset($prefs['banner'])) {
            $banner = json_decode($prefs['banner']->value, true);
            if (!empty($banner['imageUrl'])) {
                $imageUrl = Str::startsWith($banner['imageUrl'], 'http') ? $banner['imageUrl'] : url($banner['imageUrl']);
            }
        } elseif (isset($prefs['banner_imageUrl']) && $prefs['banner_imageUrl']->value) {
            $val = $prefs['banner_imageUrl']->value;
            $imageUrl = Str::startsWith($val, 'http') ? $val : url($val);
        } elseif (isset($prefs['identitas'])) {
            $idData = json_decode($prefs['identitas']->value, true);
            if (!empty($idData['logoUrl'])) {
                $imageUrl = Str::startsWith($idData['logoUrl'], 'http') ? $idData['logoUrl'] : url($idData['logoUrl']);
            }
        }

        $frontendUrl = rtrim(env('FRONTEND_URL', 'http://localhost:5173'), '/');
        $cleanPath = ltrim((string) $path, '/');
        $targetUrl = $cleanPath ? "{$frontendUrl}/{$cleanPath}" : $frontendUrl;

        $escTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        $escDesc = htmlspecialchars($description, ENT_QUOTES, 'UTF-8');
        $escKeywords = htmlspecialchars($keywords, ENT_QUOTES, 'UTF-8');
        $escAppName = htmlspecialchars($appName, ENT_QUOTES, 'UTF-8');
        $escImageUrl = htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8');
        $escTargetUrl = htmlspecialchars($targetUrl, ENT_QUOTES, 'UTF-8');

        return response("<!doctype html>
<html lang=\"id\">
<head>
    <meta charset=\"UTF-8\">
    <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">
    <title>{$escTitle}</title>
    <meta name=\"title\" content=\"{$escTitle}\">
    <meta name=\"description\" content=\"{$escDesc}\">
    <meta name=\"keywords\" content=\"{$escKeywords}\">
    <meta name=\"author\" content=\"Pemerintah Daerah Daerah Istimewa Yogyakarta\">

    <!-- Open Graph / WhatsApp / Facebook / Telegram -->
    <meta property=\"og:type\" content=\"website\">
    <meta property=\"og:url\" content=\"{$escTargetUrl}\">
    <meta property=\"og:site_name\" content=\"{$escAppName}\">
    <meta property=\"og:title\" content=\"{$escTitle}\">
    <meta property=\"og:description\" content=\"{$escDesc}\">
    <meta property=\"og:image\" content=\"{$escImageUrl}\">

    <!-- Twitter Cards -->
    <meta name=\"twitter:card\" content=\"summary_large_image\">
    <meta name=\"twitter:title\" content=\"{$escTitle}\">
    <meta name=\"twitter:description\" content=\"{$escDesc}\">
    <meta name=\"twitter:image\" content=\"{$escImageUrl}\">

    <!-- Client-side redirect for human browsers -->
    <script>
        window.location.replace('{$escTargetUrl}');
    </script>
</head>
<body>
    <noscript>
        <p><a href=\"{$escTargetUrl}\">Menuju ke {$escAppName}</a></p>
    </noscript>
</body>
</html>", 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }
}

Route::get("/", function (Request $request) {
    $ua = $request->userAgent() ?? '';
    $isCrawler = (bool) preg_match('/(facebookexternalhit|WhatsApp|Twitterbot|TelegramBot|Discordbot|LinkedInBot|Googlebot|bingbot|Baiduspider)/i', $ua);

    if ($isCrawler) {
        return renderLiveOpenGraphHtml($request);
    }

    return view("welcome");
});

// Dynamic social share & OpenGraph crawler endpoint
Route::get('/share/{path?}', function (Request $request, ?string $path = null) {
    return renderLiveOpenGraphHtml($request, $path);
})->where('path', '.*');

Route::get('/og-preview', function (Request $request) {
    return renderLiveOpenGraphHtml($request);
});

Route::get('/activate/{id}', function ($id) {
    return redirect(rtrim(env('FRONTEND_URL', 'http://localhost:5173'), '/') . '/activate/' . $id);
});

Route::get("/db-check", function (Request $request) {
    try {
        // Fetch all tables
        $tablesRaw = DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name;");
        $tables = array_column($tablesRaw, 'name');

        // Selected table (default to first table or 'users')
        $selectedTable = $request->query('table', in_array('users', $tables) ? 'users' : ($tables[0] ?? null));

        $columns = [];
        $rows = [];
        $totalRows = 0;

        if ($selectedTable && in_array($selectedTable, $tables)) {
            // Get columns info
            $columns = DB::select("PRAGMA table_info(\"{$selectedTable}\")");

            // Get total count
            $countResult = DB::select("SELECT COUNT(*) as count FROM \"{$selectedTable}\"");
            $totalRows = $countResult[0]->count ?? 0;

            // Get first 100 rows
            $rows = DB::select("SELECT * FROM \"{$selectedTable}\" LIMIT 100");
        }

        // Get count for all tables
        $tableCounts = [];
        foreach ($tables as $t) {
            $cnt = DB::select("SELECT COUNT(*) as count FROM \"{$t}\"");
            $tableCounts[$t] = $cnt[0]->count ?? 0;
        }

        // Render clean HTML
        $html = '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Viewer - ' . htmlspecialchars($selectedTable ?? 'SQLite') . '</title>
    <style>
        :root {
            --bg: #0f172a;
            --sidebar-bg: #1e293b;
            --card-bg: #1e293b;
            --border: #334155;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --accent: #38bdf8;
            --badge-bg: #334155;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background: var(--bg);
            color: var(--text-main);
            display: flex;
            height: 100vh;
            overflow: hidden;
        }
        aside {
            width: 280px;
            background: var(--sidebar-bg);
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
        }
        .sidebar-header {
            padding: 16px;
            border-bottom: 1px solid var(--border);
        }
        .sidebar-header h2 {
            font-size: 16px;
            font-weight: 700;
            color: var(--accent);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .sidebar-header p {
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 4px;
            word-break: break-all;
        }
        .table-list {
            list-style: none;
            overflow-y: auto;
            flex: 1;
            padding: 8px;
        }
        .table-item a {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 12px;
            color: var(--text-muted);
            text-decoration: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.15s;
        }
        .table-item a:hover {
            background: rgba(255,255,255,0.05);
            color: var(--text-main);
        }
        .table-item.active a {
            background: var(--accent);
            color: #0f172a;
            font-weight: 600;
        }
        .table-item.active .badge {
            background: #0f172a;
            color: var(--accent);
        }
        .badge {
            background: var(--badge-bg);
            color: var(--text-muted);
            font-size: 11px;
            padding: 2px 7px;
            border-radius: 9999px;
        }
        main {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        header {
            padding: 16px 24px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--card-bg);
        }
        .header-title {
            font-size: 18px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .header-meta {
            font-size: 12px;
            color: var(--text-muted);
        }
        .content {
            flex: 1;
            padding: 24px;
            overflow-y: auto;
        }
        .table-container {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            text-align: left;
        }
        th {
            background: #111827;
            padding: 12px 16px;
            font-weight: 600;
            color: #e2e8f0;
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            white-space: nowrap;
        }
        td {
            padding: 10px 16px;
            border-bottom: 1px solid rgba(51, 65, 85, 0.4);
            color: #cbd5e1;
            max-width: 300px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        tr:hover td {
            background: rgba(255,255,255,0.02);
        }
        .empty-state {
            padding: 48px;
            text-align: center;
            color: var(--text-muted);
            font-size: 14px;
        }
    </style>
</head>
<body>
    <aside>
        <div class="sidebar-header">
            <h2>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"></ellipse><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path></svg>
                DB Explorer
            </h2>
            <p>' . htmlspecialchars(database_path('database.sqlite')) . '</p>
        </div>
        <ul class="table-list">';

        foreach ($tables as $t) {
            $activeClass = ($t === $selectedTable) ? 'active' : '';
            $cnt = $tableCounts[$t] ?? 0;
            $html .= '<li class="table-item ' . $activeClass . '">';
            $html .= '<a href="?table=' . urlencode($t) . '">';
            $html .= '<span>' . htmlspecialchars($t) . '</span>';
            $html .= '<span class="badge">' . $cnt . '</span>';
            $html .= '</a></li>';
        }

        $html .= '</ul>
    </aside>
    <main>
        <header>
            <div class="header-title">
                <span>' . htmlspecialchars($selectedTable ?? 'No Table Selected') . '</span>
            </div>
            <div class="header-meta">
                Total Rows: <strong>' . $totalRows . '</strong> (Showing up to 100)
            </div>
        </header>
        <div class="content">';

        if (!$selectedTable) {
            $html .= '<div class="empty-state">No table selected or no tables found in database.</div>';
        } else if (empty($rows)) {
            $html .= '<div class="empty-state">Table <strong>' . htmlspecialchars($selectedTable) . '</strong> is empty.</div>';
        } else {
            $html .= '<div class="table-container"><div style="overflow-x:auto;"><table><thead><tr>';
            foreach ($columns as $col) {
                $html .= '<th>' . htmlspecialchars($col->name) . ' <span style="font-weight:normal; font-size:10px; color:var(--text-muted);">(' . htmlspecialchars($col->type) . ')</span></th>';
            }
            $html .= '</tr></thead><tbody>';

            foreach ($rows as $row) {
                $html .= '<tr>';
                foreach ($columns as $col) {
                    $colName = $col->name;
                    $val = $row->$colName ?? null;
                    if (is_null($val)) {
                        $html .= '<td style="color:var(--text-muted); font-style:italic;">NULL</td>';
                    } else {
                        $html .= '<td>' . htmlspecialchars((string)$val) . '</td>';
                    }
                }
                $html .= '</tr>';
            }
            $html .= '</tbody></table>';
        }
        $html .= '</div></div>';

        $html .= '</div></main></body></html>';

        return response($html)->header('Content-Type', 'text/html; charset=UTF-8');

    } catch (\Exception $e) {
        return response('<div style="font-family:sans-serif; padding:30px; color:#ef4444;"><h2>Database Error:</h2><p>' . htmlspecialchars($e->getMessage()) . '</p></div>', 500)
            ->header('Content-Type', 'text/html; charset=UTF-8');
    }
});
