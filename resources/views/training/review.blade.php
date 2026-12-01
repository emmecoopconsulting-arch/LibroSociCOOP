@extends('training.layout')
@section('title', 'Verifica assegnazioni')
@section('content')
<p>{{ $course->title }} · {{ $course->held_on->format('d/m/Y') }}. Controlla ogni destinatario. Le pagine dello stesso PDF assegnate alla stessa persona formeranno un unico attestato, nell’ordine originale.</p>
<form method="post" action="{{ route('formazione.confirm', [$course, $batch]) }}">
@csrf
<div class="scroll"><table><thead><tr><th>Documento</th><th>Riconoscimento</th><th>Destinatario</th></tr></thead><tbody>
@foreach($manifest['rows'] as $index => $row)
<tr><td><a target="_blank" rel="noopener" href="{{ route('formazione.preview', [$course, $batch, $row['source']]) }}#page={{ $row['page'] ?? 1 }}">{{ $manifest['sources'][$row['source']]['filename'] }} @if($row['page']) · pag. {{ $row['page'] }} @endif</a></td>
<td>{{ $row['reason'] }}</td>
<td><select aria-label="Destinatario riga {{ $index + 1 }}" name="assign[{{ $index }}]" required>
@php($selected = (string) old('assign.'.$index, $row['suggested']))
<option value="" @selected($selected === '')>Scegli destinatario</option>
<option value="0" @selected($selected === '0')>Escludi dall'importazione</option>
@foreach($people as $person)
<option value="{{ $person->id }}" @selected($selected === (string) $person->id)>{{ $person->cognome }} {{ $person->nome }} · {{ $person->codice_socio }}</option>
@endforeach
</select></td></tr>
@endforeach
</tbody></table></div><p><button>Conferma e archivia</button> <a href="{{ route('formazione.show', $course) }}">Annulla</a></p>
</form>
@endsection
