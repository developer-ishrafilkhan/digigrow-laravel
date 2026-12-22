<div id="{{ $id }}-progress" style="display:none;margin-top:18px;">
    <div style="display:flex;justify-content:space-between;font-size:14px;margin-bottom:6px;">
        <strong id="{{ $id }}-status">Starting…</strong>
        <span id="{{ $id }}-count" class="dg-mono"></span>
    </div>
    <div style="height:10px;background:var(--dg-surface-3);border:1px solid var(--dg-border);border-radius:999px;overflow:hidden;">
        <div id="{{ $id }}-bar" style="height:100%;width:0;background:var(--dg-hero-grad);transition:width .3s;"></div>
    </div>
    <div id="{{ $id }}-failures" style="display:none;margin-top:14px;">
        <div class="dg-alert dg-alert-error" style="margin-bottom:8px;">These users were not emailed (their passwords, if any, were left unchanged):</div>
        <div style="max-height:220px;overflow:auto;font-size:13px;border:1px solid var(--dg-border);border-radius:8px;padding:8px 12px;" id="{{ $id }}-failure-list"></div>
    </div>
</div>
