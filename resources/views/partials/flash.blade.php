@if(session('success'))
    <div class="alert alert-success" role="status"><i class="bi bi-check-circle me-2"></i>{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger" role="alert"><i class="bi bi-exclamation-circle me-2"></i>{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger" role="alert">
        @foreach(array_unique($errors->all()) as $error)
            <div><i class="bi bi-exclamation-circle me-2"></i>{{ $error }}</div>
        @endforeach
    </div>
@endif
