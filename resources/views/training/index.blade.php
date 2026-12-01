@extends('training.layout')
@section('title', 'Corsi e attestati')
@section('content')
<form method="post" action="{{ route('formazione.create') }}">
@csrf
<h2>Nuova edizione di un corso</h2>
<label>Titolo <input name="title" value="{{ old('title') }}" maxlength="255" required></label>
<label>Ente formatore <input name="provider" value="{{ old('provider') }}" maxlength="255"></label>
<label>Data del corso <input type="date" name="held_on" value="{{ old('held_on') }}" required></label>
<label>Scadenza attestati, se prevista <input type="date" name="expires_on" value="{{ old('expires_on') }}"></label>
<button>Crea corso</button>
</form>
<section><h2>Edizioni registrate</h2><div class="scroll"><table>
<thead><tr><th>Corso</th><th>Data</th><th>Ente</th><th>Attestati</th></tr></thead><tbody>
@forelse($courses as $course)
<tr><td><a href="{{ route('formazione.show', $course) }}">{{ $course->title }}</a></td><td>{{ $course->held_on->format('d/m/Y') }}</td><td>{{ $course->provider }}</td><td>{{ $course->documents_count }}</td></tr>
@empty<tr><td colspan="4">Nessun corso registrato.</td></tr>@endforelse
</tbody></table></div>@if($courses->hasPages())
<nav aria-label="Pagine corsi">
@if($courses->previousPageUrl())<a href="{{ $courses->previousPageUrl() }}">Precedente</a>@endif
<span>Pagina {{ $courses->currentPage() }} di {{ $courses->lastPage() }}</span>
@if($courses->nextPageUrl())<a href="{{ $courses->nextPageUrl() }}">Successiva</a>@endif
</nav>
@endif</section>
@endsection
