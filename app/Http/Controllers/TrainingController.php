<?php

namespace App\Http\Controllers;

use App\Models\Socio;
use App\Models\TrainingCourse;
use App\Services\TrainingCertificateImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class TrainingController extends Controller
{
    public function index()
    {
        return view('training.index', ['courses' => TrainingCourse::withCount('documents')->orderByDesc('held_on')->paginate(30)]);
    }

    public function create(Request $request)
    {
        $course = TrainingCourse::create($request->validate([
            'title' => 'required|string|max:255',
            'provider' => 'nullable|string|max:255',
            'held_on' => 'required|date',
            'expires_on' => 'nullable|date|after_or_equal:held_on',
        ]));

        return to_route('formazione.show', $course);
    }

    public function show(TrainingCourse $course)
    {
        return view('training.course', [
            'course' => $course,
            'documents' => $course->documents()->with('socio')->orderBy('id')->get(),
        ]);
    }

    public function prepare(Request $request, TrainingCourse $course, TrainingCertificateImport $import)
    {
        $data = $request->validate([
            'mode' => ['required', Rule::in(['individual', 'combined'])],
            'files' => ['required', 'array', 'min:1', 'max:20'],
            'files.*' => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ]);

        $batch = $import->prepare($course, $request->user()->id, $data['files'], $data['mode']);

        return to_route('formazione.review', [$course, $batch]);
    }

    public function review(Request $request, TrainingCourse $course, string $batch, TrainingCertificateImport $import)
    {
        $manifest = $import->manifest($course, $request->user()->id, $batch);
        $people = Socio::orderBy('cognome')->orderBy('nome')->get(['id', 'codice_socio', 'cognome', 'nome']);

        return view('training.review', compact('manifest', 'course', 'batch', 'people'));
    }

    public function preview(Request $request, TrainingCourse $course, string $batch, int $source, TrainingCertificateImport $import)
    {
        $manifest = $import->manifest($course, $request->user()->id, $batch);
        abort_unless(isset($manifest['sources'][$source]), 404);

        return response()->file(Storage::disk('local')->path($manifest['sources'][$source]['path']), [
            'Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store',
        ]);
    }

    public function confirm(Request $request, TrainingCourse $course, string $batch, TrainingCertificateImport $import)
    {
        $manifest = $import->manifest($course, $request->user()->id, $batch);
        $data = $request->validate([
            'assign' => ['required', 'array', 'list', 'size:'.count($manifest['rows'])],
            'assign.*' => ['required', 'integer', 'min:0'],
        ]);

        $count = $import->confirm($course, $manifest, $data['assign']);
        Storage::disk('local')->deleteDirectory($manifest['directory']);

        return to_route('formazione.show', $course)->with('status', "$count attestati archiviati.");
    }
}
