<script>
function dgJsonHeaders() {
    return {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
    };
}

/**
 * Sends a bulk job in batches: POSTs payload + after_id until the server says done.
 * opts: { id, url, total, payload, button, onDone(sent, failed) }
 */
async function dgRunBulk(opts) {
    const $ = (s) => document.getElementById(opts.id + '-' + s);
    const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
    let afterId = 0, sent = 0, failed = 0, done = false;

    opts.button.disabled = true;
    $('progress').style.display = 'block';
    $('failures').style.display = 'none';
    $('failure-list').innerHTML = '';
    $('bar').style.width = '0';
    $('status').textContent = 'Sending… keep this page open.';
    window.onbeforeunload = () => 'Sending is still in progress.';

    const update = () => {
        const n = sent + failed;
        $('count').textContent = n + ' / ' + opts.total + ' (' + sent + ' sent, ' + failed + ' failed)';
        $('bar').style.width = (opts.total ? Math.min(100, n / opts.total * 100) : 100) + '%';
    };
    update();

    try {
        while (!done) {
            const res = await fetch(opts.url, {
                method: 'POST',
                headers: dgJsonHeaders(),
                body: JSON.stringify(Object.assign({}, opts.payload, { after_id: afterId }))
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                const msg = data.message || ('Server error ' + res.status);
                throw new Error(msg);
            }
            sent += data.sent;
            failed += data.failed.length;
            data.failed.forEach((f) => {
                $('failures').style.display = 'block';
                $('failure-list').insertAdjacentHTML('beforeend',
                    '<div style="padding:4px 0;border-bottom:1px dashed var(--dg-border);"><strong class="dg-mono">' + esc(f.user_id) + '</strong> · ' + esc(f.email) + ' — <span style="color:var(--dg-danger)">' + esc(f.error) + '</span></div>');
            });
            afterId = data.next_after_id;
            done = data.done;
            update();
        }
        $('status').textContent = 'Finished: ' + sent + ' sent' + (failed ? ', ' + failed + ' failed.' : '.');
        $('bar').style.width = '100%';
        if (opts.onDone) opts.onDone(sent, failed);
    } catch (err) {
        $('status').textContent = 'Stopped: ' + err.message + ' (' + sent + ' sent before stopping.)';
        $('status').style.color = 'var(--dg-danger)';
        if (opts.onDone && sent + failed > 0) opts.onDone(sent, failed);
    } finally {
        window.onbeforeunload = null;
        opts.button.disabled = false;
    }
}
</script>
