<section data-freemiuslite class="panel panel-default">
    <div class="panel-heading">
        <button class="btn btn-xs btn-default pull-right" type="button">Refresh</button>
        <strong>Glue for Freemius and Freescout</strong>
    </div>
    <div class="panel-body" aria-live="polite">
        @foreach($products as $id => $name)
            <div data-url="{{ route('freemiuslite.status', [$conversation->id, $id]) }}" hidden>
                <strong>{{ $name }}</strong>
                <div></div>
            </div>
        @endforeach
        <span>{{ $products ? 'Checking…' : 'No Freemius products configured.' }}</span>
    </div>
</section>
<script {!! \Helper::cspNonceAttr() !!}>
document.querySelectorAll('[data-freemiuslite]').forEach(function (panel) {
    panel.removeAttribute('data-freemiuslite');
    var button = panel.querySelector('button');
    var rows = panel.querySelectorAll('[data-url]');
    var message = panel.querySelector('span');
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
                    if (result && result.html) output.innerHTML = result.html;
                    else output.textContent = result && result.error || 'Freemius lookup failed. Refresh to retry.';
                    row.hidden = false;
                    visible++;
                    fitSidebar();
                }
                if (--pending === 0) {
                    button.disabled = false;
                    message.textContent = visible ? '' : 'No Freemius account found';
                }
            };
            xhr.send();
        });
    }
    button.onclick = function () { load(true); };
    load(false);
});
</script>
