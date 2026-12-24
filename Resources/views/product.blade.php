<fieldset class="well" data-product>
    <legend class="h5">{{ $product['name'] ?: 'New product' }}</legend>
    <input type="hidden" name="products[{{ $index }}][original]" value="{{ $product['id'] }}">
    <div class="row">
        <div class="col-sm-7 form-group">
            <label for="freemfs-name-{{ $index }}">Product name</label>
            <input class="form-control" id="freemfs-name-{{ $index }}" name="products[{{ $index }}][name]" value="{{ $product['name'] }}" required maxlength="150">
        </div>
        <div class="col-sm-5 form-group">
            <label for="freemfs-id-{{ $index }}">Product ID</label>
            <input class="form-control" id="freemfs-id-{{ $index }}" name="products[{{ $index }}][id]" value="{{ $product['id'] }}" inputmode="numeric" pattern="[1-9][0-9]{0,17}" required @if($product['id']) readonly @endif>
        </div>
    </div>
    <div class="form-group">
        <label for="freemfs-token-{{ $index }}">Bearer token</label>
        <input class="form-control" id="freemfs-token-{{ $index }}" type="password" autocomplete="new-password" maxlength="4096" name="products[{{ $index }}][credential]" placeholder="{{ $product['configured'] ? 'Saved · leave blank to keep' : 'No token yet · lookups paused' }}">
    </div>
    @if($product['id'])
        <label><input type="checkbox" name="products[{{ $index }}][remove]" value="1"> Remove on save</label>
    @else
        <button class="btn btn-link text-danger" data-discard type="button">Remove row</button>
    @endif
</fieldset>
