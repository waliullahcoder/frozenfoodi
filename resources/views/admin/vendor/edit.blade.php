@extends('layouts.admin.edit_app')

@section('content')
    <div class="row g-3">
        <div class="col-lg-3 col-sm-6">
            <label for="code" class="form-label"><b>Code <span class="text-danger">*</span></b></label>
            <input type="text" class="form-control" id="code" name="code" value="{{ $data->code }}"
                placeholder="Code" required>
        </div>
        <div class="col-lg-3 col-sm-6">
            <label for="name" class="form-label"><b>Vendor Name <span class="text-danger">*</span></b></label>
            <input type="text" class="form-control" id="name" name="name" value="{{ $data->name }}"
                placeholder="Vendor Name" required>
        </div>
        <div class="col-lg-3 col-sm-6">
            <label for="contact_person" class="form-label"><b>Contact Person</b></label>
            <input type="text" class="form-control" id="contact_person" name="contact_person"
                value="{{ $data->contact_person }}" placeholder="Contact Person">
        </div>
        <div class="col-lg-3 col-sm-6">
            <label for="email" class="form-label"><b>Contact Email</b></label>
            <input type="email" class="form-control" id="email" name="email" value="{{ $data->email }}"
                placeholder="Contact Email">
        </div>
        <div class="col-lg-3 col-sm-6">
            <label for="phone" class="form-label"><b>Contact Number</b></label>
            <input type="text" class="form-control" id="phone" name="phone" value="{{ $data->phone }}"
                placeholder="Contact Number">
        </div>
        <div class="{{ Auth::user()->hasRole('Software Admin') ? 'col-lg-3' : '' }} col-sm-6">
            <label for="address" class="form-label"><b>Contact Address</b></label>
            <input type="text" class="form-control" id="address" name="address" value="{{ $data->address }}"
                placeholder="Contact Address">
        </div>
        <div class="col-lg-3 col-sm-6">
            <label for="coa_setup_id" class="form-label"><b>Account Name <span class="text-danger">*</span></b></label>
            <select name="coa_setup_id" id="coa_setup_id" class="select form-select" data-placeholder="Select Account Name"
                required>
                <option value=""></option>
                @foreach ($coas as $coa)
                    <option value="{{ $coa->id }}"
                        {{ old('coa_setup_id', $data->coa_setup_id) == $coa->id ? 'selected' : '' }}>
                        {{ $coa->head_name }} - {{ $coa->head_code }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
@endsection
