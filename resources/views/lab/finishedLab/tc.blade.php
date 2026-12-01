@extends('layouts.app')

@section('title', 'Final Test Certificate | TTC Robotronics')

@section('content')
@php
	$backUrl = request('back_url');
@endphp
<div class="d-flex justify-content-end gap-2 mb-3 tc-actions">
    <a href="{{ @$backUrl ? $backUrl :  route('lab.finished.index', $finishedLab->parent_id) }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Back
    </a>
    <button
        type="button"
        class="btn btn-sm btn-primary"
        data-download-final-tc
        data-filename="final-tc-wo-{{ $workOrderProcess->id }}-lab-{{ $finishedLab->id }}.pdf">
        <i class="fas fa-download me-1"></i> Download PDF
    </button>
    <button type="button" class="btn btn-sm btn-outline-primary" data-print-final-tc>
        <i class="fas fa-print me-1"></i> Print
    </button>
</div>

@include('lab.finishedLab.partials.certificate')
@vite('resources/js/final-tc.js')
@endsection
