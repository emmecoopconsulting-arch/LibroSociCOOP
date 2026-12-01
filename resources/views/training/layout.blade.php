<!doctype html>
<html lang="it">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') · Libro Soci COOP</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f8fafc;color:#182538;font:1rem/1.5 system-ui,sans-serif}
main{max-width:65rem;margin:auto;padding:2rem 1rem}nav{display:flex;gap:1rem}a{color:#215784}
section,form{padding:1.25rem;background:white;border:1px solid #d5dce2;border-radius:.65rem;margin:1.2rem 0}
h1,h2{line-height:1.2}label{display:block;margin:.75rem 0}input,select,button{font:inherit;padding:.45rem;max-width:100%}
button{background:#193952;color:white;border:0;border-radius:.35rem;padding:.6rem 1rem;cursor:pointer}
table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:.6rem;border-bottom:1px solid #dee4e9}
.scroll{overflow:auto}.messages{padding:1rem;background:#fff2d6}.status{padding:1rem;background:#def6e4}
</style></head>
<body><main><nav><a href="{{ url('/admin') }}">Gestionale</a><a href="{{ route('formazione.index') }}">Corsi e attestati</a></nav>
<h1>@yield('title')</h1>
@if($errors->any())<ul class="messages" role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
@if(session('status'))<p class="status" role="status">{{ session('status') }}</p>@endif
@yield('content')
</main></body></html>
