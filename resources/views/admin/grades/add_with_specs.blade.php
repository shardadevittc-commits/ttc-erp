
@extends('layouts.app')

@section('title', 'Add Grade with Properties')

@section('content')

@php

    // Detect Add or Edit
    $isEdit = !empty($grade);

    // Chemical Composition
    $elements = [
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

    // Inclusion Rating
    $inclusions = [
        'A' => 'a',
        'B' => 'b',
        'C' => 'c',
        'D' => 'd',
    ];

    // Common input value helper
    $fieldValue = function ($field, $default = '') use ($grade) {
        return old($field, data_get($grade, $field, $default));
    };

@endphp

<style>

    .form-control {
        margin: 4px 2px;
    }

    .gradeAddEdit label {
        min-width: 43px;
    }

    .custom-switch .custom-control-label::after {
        top: calc(.25rem + 2px);
        left: calc(-2.25rem + 2px);
        width: calc(1rem - 4px);
        height: calc(1rem - 4px);
        background-color: #adb5bd;
        border-radius: .5rem;
        transition: transform .15s ease-in-out;
    }

    .custom-switch .custom-control-label::before {
        left: -2.25rem;
        width: 1.75rem;
        pointer-events: all;
        border-radius: .5rem;
    }

    .custom-control-input:checked ~ .custom-control-label::before {
        color: #fff;
        border-color: #007bff;
        background-color: #007bff;
    }

    .custom-switch .custom-control-input:checked ~ .custom-control-label::after {
        background-color: #fff;
        transform: translateX(.75rem);
    }

    .sub-section-title {
        font-size: .95rem;
        font-weight: 600;
        color: #64748b;
        margin-bottom: 12px;
        text-transform: uppercase;
        letter-spacing: .05em;
    }

    .gradeAddEdit .input-group {
        flex-wrap: nowrap;
    }

    .gradeAddEdit .input-group .form-control {
        min-width: 0;
    }

    .gradeAddEdit .form-check {
        margin-right: 15px;
    }

    .gradeAddEdit .text-danger {
        font-size: 12px;
    }

    .gradeAddEdit .form-group {
        margin-bottom: 15px;
    }

    .gradeAddEdit .section-heading {
        padding: 10px;
        margin: 15px 0;
        background: #f1f5f9;
        font-size: 16px;
        font-weight: 600;
    }

</style>


<div class="main-content-inner">

    {{-- PAGE HEADER --}}

    <div class="page-header">

        <h1 class="page-heading h6 ebold">
            {{ $isEdit ? 'Edit Grade' : 'Add Grade' }}
        </h1>

        <ul class="list-inline breadcrumb d-none d-md-flex">

            <li class="breadcrumb-item">
                <i class="fa fa-home"></i>
            </li>

            <li class="breadcrumb-item">
                <a href="{{ route('grades') }}">All Grades</a>
            </li>

            <li class="breadcrumb-item">
                {{ $isEdit ? 'Edit Grade' : 'Add Grade' }}
            </li>

        </ul>

    </div>


    {{-- SUCCESS MESSAGE --}}

    @if(session('success'))

        <div class="alert alert-success">
            {{ session('success') }}
        </div>

    @endif


    {{-- ERROR MESSAGE --}}

    @if(session('error'))

        <div class="alert alert-danger">
            {{ session('error') }}
        </div>

    @endif


    {{-- VALIDATION ERRORS --}}

    @if($errors->any())

        <div class="alert alert-danger">

            <strong>Please check the following errors:</strong>

            <ul class="mb-0">

                @foreach($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif


    <div class="article">

        <div class="article-heading flex-heading">

            <h5 class="text-center">
                {{ $isEdit ? 'Edit Grade with Properties' : 'Add Grade with Properties' }}
            </h5>

            <a href="{{ route('grades') }}"
               class="btn btn-basic btn-sm">

                <i class="fa fa-arrow-left"></i> Back

            </a>

        </div>


        <div class="article-content container-max">

            <div class="gradeAddEdit mb-4">

                {{-- SAME FORM FOR ADD AND EDIT --}}

                <form
                    action="{{ $isEdit
                        ? route('grades.add_with_specs', $grade->id)
                        : route('grades.add_with_specs') }}"
                    method="POST"
                    id="gradeform"
                    autocomplete="off">

                    @csrf


                    {{-- Hidden Action --}}

                    <input
                        type="hidden"
                        name="doAction"
                        value="{{ $isEdit ? 'Update' : 'Add' }}"
                    >


                    <div class="row">


                        {{-- GRADE NAME --}}

                        <div class="col-xl-6 col-md-6 col-sm-12">

                            <div class="form-group">

                                <label for="gradeName">
                                    Grade Name
                                </label>

                                <input
                                    type="text"
                                    class="form-control"
                                    name="grade_name"
                                    id="gradeName"
                                    value="{{ $fieldValue('grade_name') }}"
                                    required
                                >

                                @error('grade')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror

                            </div>

                        </div>


                        {{-- LAB TESTING REQUIRED --}}

                        <div class="col-lg-4 col-sm-6">

                            <label>Lab Testing Required</label>

                            <div class="input-group">

                                <div class="form-check">

                                    <input
                                        class="form-check-input"
                                        type="radio"
                                        name="gradedescription"
                                        id="yes"
                                        value="yes"
                                        {{ $fieldValue('gradedescription', data_get($grade, 'gradedesc')) == 'yes' ? 'checked' : '' }}
                                    >

                                    <label class="form-check-label" for="yes">
                                        Yes
                                    </label>

                                </div>

                                <div class="form-check ml-3">

                                    <input
                                        class="form-check-input"
                                        type="radio"
                                        name="gradedescription"
                                        id="no"
                                        value="no"
                                        {{ $fieldValue('gradedescription', data_get($grade, 'gradedesc')) == 'no' ? 'checked' : '' }}
                                    >

                                    <label class="form-check-label" for="no">
                                        No
                                    </label>

                                </div>

                            </div>

                            @error('gradedescription')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror

                        </div>


                        {{-- GRADE TYPE --}}

                        <div class="col-lg-2 col-sm-6">

                            <label for="gradetype">
                                Grade Type
                            </label>

                            <select
                                name="gradetype"
                                id="gradetype"
                                class="form-control">

                                <option value="0"
                                    {{ $fieldValue('gradetype', 0) == 0 ? 'selected' : '' }}>
                                    Standard
                                </option>

                                <option value="1"
                                    {{ $fieldValue('gradetype', 0) == 1 ? 'selected' : '' }}>
                                    Modified
                                </option>

                            </select>

                            @error('gradetype')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror

                        </div>



                        {{-- CHEMICAL COMPOSITION --}}

                        <div class="col-12">

                            <h5 class="section-heading">
                                Chemical Composition (Min / Max %)
                            </h5>

                        </div>


                        @foreach($elements as $label => $name)

                            <div class="col-lg-3 col-md-4 col-sm-6">

                                <div class="form-group">

                                    <label>{{ $label }} %</label>

                                    <div class="input-group">

                                        <input
                                            type="text"
                                            class="form-control"
                                            name="{{ $name }}_min"
                                            placeholder="Min"
                                            value="{{ $fieldValue($name . '_min') }}"
                                        >

                                        <input
                                            type="text"
                                            class="form-control"
                                            name="{{ $name }}_max"
                                            placeholder="Max"
                                            value="{{ $fieldValue($name . '_max') }}"
                                        >

                                    </div>

                                    @error($name . '_min')
                                        <span class="text-danger">{{ $message }}</span>
                                    @enderror

                                    @error($name . '_max')
                                        <span class="text-danger">{{ $message }}</span>
                                    @enderror

                                </div>

                            </div>

                        @endforeach



                        {{-- MECHANICAL PROPERTIES --}}

                        <div class="col-12">

                            <h5 class="section-heading">
                                Mechanical Properties
                            </h5>

                        </div>


                        {{-- LEGACY TS --}}

                        <div class="col-lg-12 d-none">

                            <div class="form-group">

                                <label>T.S</label>

                                <input
                                    type="text"
                                    class="form-control"
                                    name="ts"
                                    value="{{ $fieldValue('ts') }}"
                                >

                            </div>

                        </div>


                        {{-- T.S --}}

                        <div class="col-lg-3 col-md-6">

                            <div class="form-group">

                                <label>T.S (Min / Max)</label>

                                <div class="input-group">

                                    <input
                                        type="text"
                                        class="form-control"
                                        name="ts_min"
                                        placeholder="Min"
                                        value="{{ $fieldValue('ts_min') }}"
                                    >

                                    <input
                                        type="text"
                                        class="form-control"
                                        name="ts_max"
                                        placeholder="Max"
                                        value="{{ $fieldValue('ts_max') }}"
                                    >

                                </div>

                            </div>

                        </div>


                        {{-- LEGACY YS --}}

                        <div class="col-lg-3 d-none">

                            <div class="form-group">

                                <label>Y.S</label>

                                <input
                                    type="text"
                                    class="form-control"
                                    name="ys"
                                    value="{{ $fieldValue('ys') }}"
                                >

                            </div>

                        </div>


                        {{-- LEGACY EL --}}

                        <div class="col-lg-3 d-none">

                            <div class="form-group">

                                <label>EL</label>

                                <input
                                    type="text"
                                    class="form-control"
                                    name="el"
                                    value="{{ $fieldValue('el') }}"
                                >

                            </div>

                        </div>


                        {{-- Y.S --}}

                        <div class="col-lg-3 col-md-6">

                            <div class="form-group">

                                <label>Y.S (Min / Max)</label>

                                <div class="input-group">

                                    <input
                                        type="text"
                                        class="form-control"
                                        name="ys_min"
                                        placeholder="Min"
                                        value="{{ $fieldValue('ys_min') }}"
                                    >

                                    <input
                                        type="text"
                                        class="form-control"
                                        name="ys_max"
                                        placeholder="Max"
                                        value="{{ $fieldValue('ys_max') }}"
                                    >

                                </div>

                            </div>

                        </div>


                        {{-- EL --}}

                        <div class="col-lg-3 col-md-6">

                            <div class="form-group">

                                <label>EL (Min / Max)</label>

                                <div class="input-group">

                                    <input
                                        type="text"
                                        class="form-control"
                                        name="el_min"
                                        placeholder="Min"
                                        value="{{ $fieldValue('el_min') }}"
                                    >

                                    <input
                                        type="text"
                                        class="form-control"
                                        name="el_max"
                                        placeholder="Max"
                                        value="{{ $fieldValue('el_max') }}"
                                    >

                                </div>

                            </div>

                        </div>


                        {{-- HARDNESS --}}

                        <div class="col-lg-3 col-md-6">

                            <div class="form-group">

                                <label>Hardness</label>

                                <div class="input-group">

                                    <input
                                        type="text"
                                        class="form-control"
                                        name="hns_min"
                                        placeholder="Min"
                                        value="{{ $fieldValue('hns_min') }}"
                                    >

                                    <input
                                        type="text"
                                        class="form-control"
                                        name="hns_max"
                                        placeholder="Max"
                                        value="{{ $fieldValue('hns_max') }}"
                                    >

                                    <select
                                        class="form-control"
                                        name="hardness">

                                        <option value="BHN"
                                            {{ $fieldValue('hardness', 'BHN') == 'BHN' ? 'selected' : '' }}>
                                            BHN
                                        </option>

                                        <option value="HRC"
                                            {{ $fieldValue('hardness') == 'HRC' ? 'selected' : '' }}>
                                            HRC
                                        </option>

                                    </select>

                                </div>

                            </div>

                        </div>



                        {{-- METALLOGRAPHIC CHARACTERISTICS --}}

                        <div class="col-12">

                            <h5 class="section-heading">
                                Metallographic Characteristics
                            </h5>

                        </div>


                        {{-- INCLUSION RATING --}}

                        <div class="col-12">

                            <h6 class="sub-section-title">
                                Inclusion Rating (IS:4163)
                            </h6>

                        </div>


                        @foreach($inclusions as $label => $name)

                            <div class="col-lg-3 col-md-6">

                                <div class="form-group">

                                    <label>
                                        {{ $label }} (Thick / Thin)
                                    </label>

                                    <div class="input-group">

                                        <input
                                            type="text"
                                            class="form-control"
                                            name="{{ $name }}_thick"
                                            placeholder="Thick"
                                            value="{{ $fieldValue($name . '_thick') }}"
                                        >

                                        <input
                                            type="text"
                                            class="form-control"
                                            name="{{ $name }}_thin"
                                            placeholder="Thin"
                                            value="{{ $fieldValue($name . '_thin') }}"
                                        >

                                    </div>

                                </div>

                            </div>

                        @endforeach



                        {{-- DECARB --}}

                        <div class="col-lg-3 col-md-6 mt-3">

                            <h6 class="sub-section-title">
                                Decarb (IS:6396)
                            </h6>

                            <input
                                type="text"
                                class="form-control"
                                name="decarb"
                                placeholder="Req"
                                value="{{ $fieldValue('decarb') }}"
                            >

                        </div>


                        {{-- GRAIN SIZE --}}

                        <div class="col-lg-3 col-md-6 mt-3">

                            <h6 class="sub-section-title">
                                Grain Size (IS:4748)
                            </h6>

                            <input
                                type="text"
                                class="form-control"
                                name="grain_size"
                                placeholder="Req"
                                value="{{ $fieldValue('grain_size') }}"
                            >

                        </div>


                        {{-- MICRO STRUCTURE --}}

                        <div class="col-lg-3 col-md-6 mt-3">

                            <h6 class="sub-section-title">
                                Micro Structure
                            </h6>

                            <input
                                type="text"
                                class="form-control"
                                name="micro_structure"
                                value="{{ $fieldValue('micro_structure') }}"
                            >

                        </div>



                        {{-- GAS CONTENT --}}

                        <div class="col-12 mt-4">

                            <h6 class="sub-section-title">
                                Gas Content
                            </h6>

                        </div>


                        @foreach([
                            'h2' => 'H2',
                            'o2' => 'O2',
                            'n2' => 'N2'
                        ] as $name => $label)

                            <div class="col-lg-3 col-md-6">

                                <div class="form-group">

                                    <label>{{ $label }}</label>

                                    <input
                                        type="text"
                                        class="form-control"
                                        name="{{ $name }}"
                                        placeholder="{{ $label }}"
                                        value="{{ $fieldValue($name) }}"
                                    >

                                </div>

                            </div>

                        @endforeach



                        {{-- MACRO TEST --}}

                        <div class="col-lg-3 col-md-6">

                            <div class="form-group">

                                <label>Macro</label>

                                <input
                                    type="text"
                                    class="form-control"
                                    name="macro_test"
                                    placeholder="Macro"
                                    value="{{ $fieldValue('macro_test') }}"
                                >

                            </div>

                        </div>


                        {{-- STEP DOWN TEST --}}

                        <div class="col-lg-3 col-md-6">

                            <div class="form-group">

                                <label>Step Down Test</label>

                                <input
                                    type="text"
                                    class="form-control"
                                    name="step_down_test"
                                    placeholder="Step Down Test"
                                    value="{{ $fieldValue('step_down_test') }}"
                                >

                            </div>

                        </div>



                        {{-- NON DESTRUCTIVE TESTING --}}

                        <div class="col-12">

                            <h5 class="section-heading">
                                Non Destructive Testing
                            </h5>

                        </div>


                        {{-- SPARK TEST --}}

                        <div class="col-lg-3 col-md-6 mt-3">

                            <div class="form-group pl-4">

                                <div class="custom-control custom-switch">

                                    <input
                                        type="checkbox"
                                        name="spark_test"
                                        value="1"
                                        class="custom-control-input"
                                        id="customSwitch1"
                                        {{ $fieldValue('spark_test', 0) == 1 ? 'checked' : '' }}
                                    >

                                    <label
                                        class="custom-control-label"
                                        for="customSwitch1">

                                        Spark Test

                                    </label>

                                </div>

                            </div>

                        </div>


                        {{-- ULTRASONIC TEST --}}

                        <div class="col-lg-3 col-md-6 mt-3">

                            <div class="form-group pl-4">

                                <div class="custom-control custom-switch">

                                    <input
                                        type="checkbox"
                                        name="ultrasonic_test"
                                        value="1"
                                        class="custom-control-input"
                                        id="customSwitch2"
                                        {{ $fieldValue('ultrasonic_test', 0) == 1 ? 'checked' : '' }}
                                    >

                                    <label
                                        class="custom-control-label"
                                        for="customSwitch2">

                                        Ultrasonic Test

                                    </label>

                                </div>

                            </div>

                        </div>


                        {{-- ANTI MIXUP TEST --}}

                        <div class="col-lg-3 col-md-6 mt-3">

                            <div class="form-group pl-4">

                                <div class="custom-control custom-switch">

                                    <input
                                        type="checkbox"
                                        name="anti_mixup_test"
                                        value="1"
                                        class="custom-control-input"
                                        id="customSwitch3"
                                        {{ $fieldValue('anti_mixup_test', 0) == 1 ? 'checked' : '' }}
                                    >

                                    <label
                                        class="custom-control-label"
                                        for="customSwitch3">

                                        Anti Mix Up Test

                                    </label>

                                </div>

                            </div>

                        </div>



                        {{-- COLOR CODE --}}

                        <div class="col-lg-3 col-md-6 mt-3">

                            <div class="form-group pl-4">

                                <label class="d-block">
                                    Color Code
                                </label>

                                <div class="form-group d-flex align-items-center">

                                    <input
                                        type="color"
                                        name="color_code"
                                        value="{{ $fieldValue('color_code', '#000000') }}"
                                    >

                                    <label class="ml-2 mb-0">
                                        Color Code
                                    </label>

                                </div>

                            </div>

                        </div>



                        {{-- SUBMIT BUTTON --}}

                        <div class="col-12 mt-4">

                            <button
                                type="submit"
                                name="submt_btn"
                                value="1"
                                class="btn btn-basic">

                                <i class="fa fa-check"></i>

                                {{ $isEdit ? 'Update Grade' : 'Add Grade' }}

                            </button>


                            <a href="{{ route('grades') }}"
                               class="btn btn-secondary">

                                Cancel

                            </a>

                        </div>


                    </div>

                </form>

            </div>

        </div>

    </div>

</div>

@endsection
