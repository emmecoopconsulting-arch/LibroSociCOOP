@extends('training.layout')
@section('title', $course->title)
@section('content')
<p>{{ $course->held_on->format('d/m/Y') }} · {{ $course->provider }}
@if($course->expires_on) · Scadenza {{ $course->expires_on->format('d/m/Y') }} @endif</p>
<form action="{{ route('formazione.prepare', $course) }}" method="post" enctype="multipart/form-data">
@csrf
<h2>Importa attestati</h2>
<label><input required type="radio" name="mode" value="individual" checked> PDF individuali, un file completo per dipendente</label>
<label><input type="radio" name="mode" value="combined"> PDF cumulativi, assegnazione pagina per pagina</label>
<label>Seleziona fino a 20 PDF (20 MB ciascuno) <input required type="file" name="files[]" accept="application/pdf,.pdf" multiple></label>
<button>Prepara assegnazioni</button>
</form>
<section><h2>Attestati nel fascicolo</h2><ul>
@forelse($documents as $document)
<li>{{ $document->socio?->cognome }} {{ $document->socio?->nome }} {{ $document->socio?->codice_socio }}
<a href="{{ route('local-files.file', ['path' => \Illuminate\Support\Facades\Crypt::encryptString($document->file_path), 'download' => 1]) }}">Scarica attestato</a></li>
@empty<li>Nessun attestato archiviato.</li>@endforelse
</ul></section>
@endsection
