<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>@yield('title', 'SPK') | Calista Music Palembang</title>
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='8' fill='%23b5893a'/><path d='M13 22V9l9-2v12' stroke='white' stroke-width='2.4' fill='none'/><circle cx='10.5' cy='22' r='3' fill='white'/><circle cx='19.5' cy='19.5' r='3' fill='white'/></svg>">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
@stack('styles')
<link href="{{ asset('css/calista.css') }}?v={{ filemtime(public_path('css/calista.css')) }}" rel="stylesheet">
