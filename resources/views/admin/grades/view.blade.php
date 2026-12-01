
@extends('layouts.app')

@section('content')

@php
    $back = request('back_url');
@endphp

<div>
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-1" style="font-size: 0.8rem;">
            <li class="breadcrumb-item">
                <a href="{{ route('dashboard') }}"
                   class="text-decoration-none text-muted">
                    Dashboard
                </a>
            </li>

            <li class="breadcrumb-item">
                <a href="{{ route('grades') }}"
                   class="text-decoration-none text-muted">
                    Grades
                </a>
            </li>

            <li class="breadcrumb-item active text-danger fw-semibold">
                View Grade
            </li>
        </ol>
    </nav>
</div>

<div class="page-header">
    <div class="page-header__inner">

        <div class="page-header__content">
            <div class="page-header__title">
                <h6>Manage Grades</h6>
            </div>
        </div>

        <div class="page-header__actions">

            <a href="{{ route('grades.add_with_specs', $grade->id) }}"
               class="btn btn-outline-secondary px-3 py-2 fw-semibold rounded-3">
                <i class="far fa-edit"></i> Edit
            </a>

            <a href="{{ $back ?: route('grades') }}"
               class="btn btn-outline-secondary px-3 py-2 fw-semibold rounded-3">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
            </a>

        </div>
    </div>
</div>

<div class="content_area">
    <div class="container-xxl flex-grow-1 container-p-y">

        <div class="row">

            {{-- Grade Information --}}
            <div class="col-12 col-lg-8">

                <div class="card mb-4">

                    <div class="card-header view_header">
                        <h5 class="mb-0">Grade Information</h5>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive">

                            <table class="table table-bordered mb-0">
                                <tbody>

                                    <tr>
                                        <th width="35%">Grade ID</th>
                                        <td>{{ $grade->id ?? '-' }}</td>
                                    </tr>

                                    <tr>
                                        <th>Grade Name</th>
                                        <td>{{ $grade->grade_name ?? '-' }}</td>
                                    </tr>

                                    <tr>
                                        <th>Grade Description</th>
                                        <td>
                                            {{ ($grade->gradedesc ?? 0) == 1 ? 'Yes' : 'No' }}
                                        </td>
                                    </tr>

                                    <tr>
                                        <th>Grade Type</th>
                                        <td>
                                            {{ ($grade->gradetype ?? 0) == 1 ? 'Finished' : 'Semi Finished' }}
                                        </td>
                                    </tr>

                                    <tr>
                                        <th>Color Code</th>
                                        <td>{{ $grade->color_code ?? '-' }}</td>
                                    </tr>

                                </tbody>
                            </table>

                        </div>
                    </div>

                </div>

                {{-- Chemical Composition --}}
                <div class="card mb-4">

                    <div class="card-header view_header">
                        <h5 class="mb-0">Chemical Composition</h5>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive">

                            <table class="table table-bordered mb-0">
                                <thead>
                                    <tr>
                                        <th>Element</th>
                                        <th>Minimum</th>
                                        <th>Maximum</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @php
                                        $chemicalFields = [
                                            'C'  => 'cval',
                                            'P'  => 'pval',
                                            'Cu' => 'cuval',
                                            'W'  => 'wval',
                                            'Mn' => 'mnval',
                                            'Al' => 'alval',
                                            'Ni' => 'nival',
                                            'B'  => 'bval',
                                            'Si' => 'sival',
                                            'Cr' => 'crval',
                                            'V'  => 'vval',
                                            'Zn' => 'znval',
                                            'S'  => 'sval',
                                            'Mo' => 'moval',
                                            'Ti' => 'tival',
                                            'Fe' => 'feval',
                                        ];
                                    @endphp

                                    @foreach($chemicalFields as $name => $field)
                                        <tr>
                                            <td>{{ $name }}</td>
                                            <td>{{ $grade->{$field.'_min'} ?? '-' }}</td>
                                            <td>{{ $grade->{$field.'_max'} ?? '-' }}</td>
                                        </tr>
                                    @endforeach

                                </tbody>
                            </table>

                        </div>
                    </div>

                </div>

                {{-- Mechanical Properties --}}
                <div class="card mb-4">

                    <div class="card-header view_header">
                        <h5 class="mb-0">Mechanical Properties</h5>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive">

                            <table class="table table-bordered mb-0">
                                <thead>
                                    <tr>
                                        <th>Property</th>
                                        <th>Value</th>
                                        <th>Minimum</th>
                                        <th>Maximum</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <tr>
                                        <td>Tensile Strength</td>
                                        <td>{{ $grade->ts ?? '-' }}</td>
                                        <td>{{ $grade->ts_min ?? '-' }}</td>
                                        <td>{{ $grade->ts_max ?? '-' }}</td>
                                    </tr>

                                    <tr>
                                        <td>Yield Strength</td>
                                        <td>{{ $grade->ys ?? '-' }}</td>
                                        <td>{{ $grade->ys_min ?? '-' }}</td>
                                        <td>{{ $grade->ys_max ?? '-' }}</td>
                                    </tr>

                                    <tr>
                                        <td>Elongation</td>
                                        <td>{{ $grade->el ?? '-' }}</td>
                                        <td>{{ $grade->el_min ?? '-' }}</td>
                                        <td>{{ $grade->el_max ?? '-' }}</td>
                                    </tr>

                                    <tr>
                                        <td>Hardness</td>
                                        <td>{{ $grade->hardness ?? '-' }}</td>
                                        <td>{{ $grade->hns_min ?? '-' }}</td>
                                        <td>{{ $grade->hns_max ?? '-' }}</td>
                                    </tr>
                                </tbody>
                            </table>

                        </div>
                    </div>

                </div>

                {{-- Inclusion Properties --}}
                <div class="card mb-4">

                    <div class="card-header view_header">
                        <h5 class="mb-0">Inclusion Properties</h5>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive">

                            <table class="table table-bordered mb-0">
                                <thead>
                                    <tr>
                                        <th>Type</th>
                                        <th>Thick</th>
                                        <th>Thin</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @foreach(['a', 'b', 'c', 'd'] as $type)
                                        <tr>
                                            <td>{{ strtoupper($type) }}</td>
                                            <td>{{ $grade->{$type.'_thick'} ?? '-' }}</td>
                                            <td>{{ $grade->{$type.'_thin'} ?? '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>

                        </div>
                    </div>

                </div>

                {{-- Other Specifications --}}
                <div class="card mb-4">

                    <div class="card-header view_header">
                        <h5 class="mb-0">Other Specifications</h5>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive">

                            <table class="table table-bordered mb-0">
                                <tbody>

                                    @foreach([
                                        'decarb' => 'Decarburization',
                                        'grain_size' => 'Grain Size',
                                        'micro_structure' => 'Micro Structure',
                                        'h2' => 'Hydrogen (H2)',
                                        'o2' => 'Oxygen (O2)',
                                        'n2' => 'Nitrogen (N2)',
                                        'macro_test' => 'Macro Test',
                                        'step_down_test' => 'Step Down Test',
                                    ] as $field => $label)
                                        <tr>
                                            <th width="35%">{{ $label }}</th>
                                            <td>{{ $grade->{$field} ?? '-' }}</td>
                                        </tr>
                                    @endforeach

                                    <tr>
                                        <th>Spark Test</th>
                                        <td>{{ !empty($grade->spark_test) ? 'Yes' : 'No' }}</td>
                                    </tr>

                                    <tr>
                                        <th>Ultrasonic Test</th>
                                        <td>{{ !empty($grade->ultrasonic_test) ? 'Yes' : 'No' }}</td>
                                    </tr>

                                    <tr>
                                        <th>Anti Mixup Test</th>
                                        <td>{{ !empty($grade->anti_mixup_test) ? 'Yes' : 'No' }}</td>
                                    </tr>

                                </tbody>
                            </table>

                        </div>
                    </div>

                </div>

            </div>

            {{-- Other Information --}}
            <div class="col-12 col-lg-4">

                <div class="card mb-4">

                    <div class="card-header view_header">
                        <h5 class="mb-0">Other Information</h5>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive">

                            <table class="table table-bordered mb-0">
                                <tbody>

                                    <tr>
                                        <th>Created On</th>
                                        <td>{{ _dt($grade->created_at) ?? '-' }}</td>
                                    </tr>

                                    <tr>
                                        <th>Modified On</th>
                                        <td>{{ _dt($grade->updated_at) ?? '-' }}</td>
                                    </tr>

                                </tbody>
                            </table>

                        </div>
                    </div>

                </div>

            </div>

        </div>

    </div>
</div>

@endsection
