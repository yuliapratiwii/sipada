<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class PreviewDrafController extends Controller
{
    public function show(string $key): Response
    {
        $payload = Cache::get("sipada_preview_{$key}");

        if (! $payload) {
            abort(404, 'Pratinjau draf kedaluwarsa. Silakan klik tombol Pratinjau Draf kembali.');
        }

        if (is_string($payload)) {
            return response($payload, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        }

        // Multi-dokumen switcher dalam tab penuh
        $items = $payload['items'] ?? [];
        $label = $payload['label'] ?? 'Pilih Dokumen';

        if (count($items) <= 1) {
            return response($items[0]['html'] ?? '', 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        }

        $options = collect($items)
            ->map(fn ($item, $i) => '<option value="' . $i . '">' . e($item['label']) . '</option>')
            ->implode('');

        $frames = collect($items)
            ->map(fn ($item, $i) => '<iframe id="frame-' . $i . '" srcdoc="' . e($item['html']) . '" style="display:' . ($i === 0 ? 'block' : 'none') . '; width:100%; height:calc(100vh - 46px); border:none;"></iframe>')
            ->implode('');

        $html = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Pratinjau Draf — SIPADA</title>'
            . '<style>body{margin:0;padding:0;background:#525659;font-family:system-ui,-apple-system,sans-serif;overflow:hidden;}'
            . '.switcher-bar{height:46px;background:#1E293B;color:#F8FAFC;display:flex;align-items:center;gap:12px;padding:0 18px;font-size:13px;border-bottom:1px solid #334155;}'
            . '.switcher-bar select{background:#0F172A;color:#F8FAFC;border:1px solid #475569;border-radius:6px;padding:5px 10px;font-size:13px;min-width:280px;}'
            . '</style></head><body>'
            . '<div class="switcher-bar"><strong>' . e($label) . ':</strong>'
            . '<select onchange="document.querySelectorAll(\'iframe[id^=frame-]\').forEach((f,i)=>f.style.display=(i==this.value?\'block\':\'none\'));">'
            . $options . '</select></div>'
            . $frames
            . '</body></html>';

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }
}
