@php
    $products = \Modules\FreemFS\Controller::settingsRows();
    $blank = ['id' => '', 'name' => '', 'configured' => false];
@endphp
<div class="col-xs-12">
    @if(session('freemfs_error'))
        <p class="alert alert-danger" role="alert">{{ session('freemfs_error') }}</p>
    @elseif(session('freemfs_saved'))
        <p class="alert alert-success" role="status">Products saved.</p>
    @endif
    <p>Enter each product’s token without the Bearer prefix. Leave it blank to keep a saved token. Products without tokens stay out of ticket lookups.</p>
    <form method="post" action="{{ route('freemfs.save') }}" id="freemfs-products">
        {{ csrf_field() }}
        <input type="hidden" name="revision" value="{{ \Modules\FreemFS\Controller::revision() }}">
        <div data-rows>
            @foreach($products ?: [$blank] as $index => $product)
                @include('freemfs::product', compact('index', 'product'))
            @endforeach
        </div>
        <template data-template>
            @include('freemfs::product', ['index' => '__row__', 'product' => $blank])
        </template>
        <input type="hidden" name="complete" value="1">
        <button class="btn btn-default" type="button" data-add>Add product</button>
        <button class="btn btn-primary" type="submit">Save products</button>
    </form>
</div>
<script {!! \Helper::cspNonceAttr() !!}>
(function (form) {
    var rows = form.querySelector('[data-rows]');
    var next = rows.children.length;
    form.querySelector('[data-add]').addEventListener('click', function () {
        var markup = form.querySelector('template').innerHTML.replace(/__row__/g, String(next++));
        rows.insertAdjacentHTML('beforeend', markup);
        rows.lastElementChild.querySelector('input[required]').focus();
    });
    rows.addEventListener('click', function (event) {
        if (event.target.matches('[data-discard]')) {
            event.target.closest('fieldset').remove();
            form.querySelector('[data-add]').focus();
        }
    });
})(document.getElementById('freemfs-products'));
</script>
