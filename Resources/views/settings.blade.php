@php
    abort_unless(auth()->user()->isAdmin(), 403);
    $products = \Modules\FreemFS\Controller::names();
@endphp
@if(session('freemfs_error'))
    <p class="alert alert-danger">{{ session('freemfs_error') }}</p>
@elseif(session('freemfs_saved'))
    <p class="alert alert-success">Products saved.</p>
@endif
<p>Use the product’s API Bearer token without the Bearer prefix. Leave it blank to keep a saved token.</p>
@foreach($products + ['new' => ''] as $id => $name)
    <form method="post" action="{{ route('freemfs.save') }}" class="well">
        {{ csrf_field() }}
        @if($id === 'new')
            <h4>Add product</h4>
            <input type="hidden" name="new" value="1">
        @endif
        <div class="form-group">
            <label for="freemfs-name-{{ $id }}">Product name</label>
            <input class="form-control" id="freemfs-name-{{ $id }}" name="name" value="{{ $name }}" required maxlength="150">
        </div>
        <div class="form-group">
            <label for="freemfs-id-{{ $id }}">Product ID</label>
            <input class="form-control" id="freemfs-id-{{ $id }}" name="product" inputmode="numeric" pattern="[1-9][0-9]{0,17}" required @if($id !== 'new') readonly value="{{ $id }}" @endif>
        </div>
        <div class="form-group">
            <label for="freemfs-key-{{ $id }}">Bearer token</label>
            <input class="form-control" id="freemfs-key-{{ $id }}" type="password" autocomplete="new-password" name="credential" @if($id === 'new') required @endif>
        </div>
        <button class="btn btn-primary">{{ $id === 'new' ? 'Add product' : 'Save changes' }}</button>
        @if($id !== 'new')
            <button class="btn btn-link text-danger" name="remove" value="1" formnovalidate onclick="return confirm('Remove this product and its stored token?')">Remove</button>
        @endif
    </form>
@endforeach
