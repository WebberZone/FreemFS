<style {!! \Helper::cspNonceAttr() !!}>
.ffs-panel { background:#f7fafb; border:1px solid #dee6e7; border-radius:9px; padding:12px; margin:14px 0; color:#193644; font-size:13px; line-height:1.45; overflow-wrap:anywhere; }
.ffs-panel .ffs-heading { display:flex; align-items:center; flex-wrap:wrap; gap:6px; padding-bottom:10px; border-bottom:1px solid #d7e0e1; font-size:17px; }
.ffs-heading button { margin-left:auto; }
.ffs-panel [data-url], .ffs-panel .ffs-message:not(:empty) { padding-top:12px; }
.ffs-panel [data-url][hidden] { display:none; }
.ffs-panel [data-url] > strong { font-size:15px; }
.ffs-panel .ffs-account > a { color:#376479; display:block; margin:2px 0 8px; }
.ffs-panel .ffs-account dl { display:grid; grid-template-columns:minmax(min-content,max-content) minmax(0,1fr); gap:7px 8px; margin:12px 0 0; }
.ffs-panel .ffs-account dt, .ffs-panel .ffs-account dd { margin:0; line-height:inherit; }
.ffs-panel .ffs-account dt { color:#526570; font-weight:400; }
.ffs-panel .ffs-account dd { text-align:right; font-weight:700; }
.ffs-panel .ffs-account dl + dl, .ffs-panel .ffs-account + .ffs-account, .ffs-panel [data-url]:not([hidden]) ~ [data-url] { border-top:1px solid #d7e0e1; margin-top:12px; padding-top:12px; }
.ffs-panel .ffs-active { color:#14634b; }
.ffs-panel .ffs-inactive, .ffs-panel .ffs-error { color:#983d26; }
.ffs-panel .ffs-status::before { content:""; background:currentColor; width:8px; height:8px; display:inline-block; border-radius:50%; margin-right:5px; }
</style>
<section data-freemfs class="ffs-panel" aria-label="FreemFS">
    <div class="ffs-heading">
        @include('freemfs::mailbox')
        <strong>FreemFS</strong>
        <button class="btn btn-xs btn-default" type="button">Refresh</button>
    </div>
    <div aria-live="polite">
        @foreach($products as $id => $name)
            <div data-url="{{ route('freemfs.status', [$conversation->id, $id]) }}" hidden>
                <strong>{{ $name }}</strong>
                <div></div>
            </div>
        @endforeach
        <span class="ffs-message">{{ $products ? 'Checking…' : 'No Freemius products configured.' }}</span>
    </div>
</section>
<script {!! \Helper::cspNonceAttr() !!}>
document.querySelectorAll('[data-freemfs]').forEach(function (panel) {
    panel.removeAttribute('data-freemfs');
    var button = panel.querySelector('button');
    var rows = panel.querySelectorAll('[data-url]');
    var message = panel.querySelector('.ffs-message');
    function fitSidebar() {
        if (panel.closest('#conv-layout-customer') && window.innerWidth > 1100 &&
            typeof window.adjustCustomerSidebarHeight === 'function') {
            window.adjustCustomerSidebarHeight();
        }
    }
    window.addEventListener('load', fitSidebar, {once: true});
    function load(refresh) {
        button.disabled = true;
        if (!rows.length) return;
        message.textContent = 'Checking…';
        var pending = rows.length, visible = 0;
        rows.forEach(function (row) {
            row.hidden = true;
            var output = row.querySelector('div');
            var xhr = new XMLHttpRequest();
            xhr.open('GET', row.dataset.url + (refresh ? '?refresh=1' : ''));
            xhr.timeout = 16000;
            xhr.responseType = 'json';
            xhr.onloadend = function () {
                var result = xhr.status === 200 && xhr.response;
                if (!result || result.empty !== true) {
                    output.classList.toggle('ffs-error', !(result && result.html));
                    if (result && result.html) output.innerHTML = result.html;
                    else output.textContent = result && result.error || 'Freemius lookup failed. Refresh to retry.';
                    row.hidden = false;
                    visible++;
                }
                if (--pending === 0) {
                    button.disabled = false;
                    message.textContent = visible ? '' : 'No Freemius account found';
                }
                fitSidebar();
            };
            xhr.send();
        });
    }
    button.onclick = function () { load(true); };
    load(false);
});
</script>
