@php
    abort_unless(auth()->user()->isAdmin(), 403);
    $products = \Modules\FreemiusLite\Controller::names();
@endphp
@if(session('fml_error'))
    <p class="alert alert-danger">{{ session('fml_error') }}</p>
@elseif(session('fml_saved'))
    <p class="alert alert-success">Products saved.</p>
@endif
<p>Use the product’s API Bearer token without the Bearer prefix. Leave it blank to keep a saved token.</p>
@foreach($products + ['new' => ''] as $id => $name)
    <form method="post" action="{{ route('freemiuslite.save') }}" class="well">
        {{ csrf_field() }}
        @if($id === 'new')
            <h4>Add product</h4>
            <input type="hidden" name="new" value="1">
        @endif
        <div class="form-group">
            <label for="fml-name-{{ $id }}">Product name</label>
            <input class="form-control" id="fml-name-{{ $id }}" name="name" value="{{ $name }}" required maxlength="150">
        </div>
        <div class="form-group">
            <label for="fml-id-{{ $id }}">Product ID</label>
            <input class="form-control" id="fml-id-{{ $id }}" name="product" inputmode="numeric" pattern="[1-9][0-9]{0,17}" required @if($id !== 'new') readonly value="{{ $id }}" @endif>
        </div>
        <div class="form-group">
            <label for="fml-key-{{ $id }}">Bearer token</label>
            <input class="form-control" id="fml-key-{{ $id }}" type="password" autocomplete="new-password" name="credential" @if($id === 'new') required @endif>
        </div>
        <button class="btn btn-primary">{{ $id === 'new' ? 'Add product' : 'Save changes' }}</button>
        @if($id !== 'new')
            <button class="btn btn-link text-danger" name="remove" value="1" formnovalidate onclick="return confirm('Remove this product and its stored token?')">Remove</button>
        @endif
    </form>
@endforeach
