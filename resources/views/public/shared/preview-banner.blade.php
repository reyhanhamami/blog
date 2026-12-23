{{-- Visible only to the Superadmin who started the preview. Inline styles keep it independent of every template. --}}
<div role="status" data-template-preview-banner style="position:fixed;left:50%;bottom:16px;z-index:90;transform:translateX(-50%);display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:8px 16px;width:max-content;max-width:calc(100vw - 24px);padding:10px 16px;border-radius:10px;background:#0f172a;color:#fff;font-size:14px;line-height:1.4;box-shadow:0 8px 28px #0005">
    <span><strong>Preview Mode</strong>: {{ $template['name'] }}</span>
    <form method="post" action="{{ route('admin.settings.templates.preview.stop') }}" target="_top" style="margin:0">@csrf<button type="submit" style="padding:6px 12px;border:1px solid #fff9;border-radius:7px;background:transparent;color:#fff;cursor:pointer;font-size:14px">Akhiri preview</button></form>
</div>
