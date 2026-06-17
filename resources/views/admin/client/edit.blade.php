@extends('layouts.admin.edit_app')

@section('content')
    <div class="row g-3">
        <div class="col-sm-6">
            <label for="code" class="form-label"><b>Client Code <span class="text-danger">*</span></b></label>
            <input type="text" class="form-control" id="code" name="code" value="{{ $data->code }}" required
                placeholder="Client Code">
        </div>
        <div class="col-sm-6">
            <label for="name" class="form-label"><b>Client Name <span class="text-danger">*</span></b></label>
            <input type="text" class="form-control" id="name" name="name" value="{{ old('name', $data->name) }}"
                placeholder="Client Name" required>
        </div>
        <div class="col-sm-6">
            <label for="contact_person" class="form-label"><b>Contact Person</b></label>
            <input type="text" class="form-control" id="contact_person" name="contact_person"
                value="{{ old('contact_person', $data->contact_person) }}" placeholder="Contact Person">
        </div>
        <div class="col-sm-6">
            <label for="email" class="form-label"><b>Email</b></label>
            <input type="email" class="form-control" id="email" name="email"
                value="{{ old('email', $data->email) }}" placeholder="Contact Email">
        </div>
        <div class="col-sm-6">
            <label for="phone" class="form-label"><b>Phone Number <span class="text-danger">*</span></b></label>
            <input type="text" class="form-control" id="phone" name="phone" required
                value="{{ old('phone', $data->phone) }}" placeholder="Contact Number">
        </div>
        <div class="col-sm-6">
            <label for="address" class="form-label"><b>Address</b></label>
            <input type="text" class="form-control" id="address" name="address"
                value="{{ old('address', $data->address) }}" placeholder="Contact Address">
        </div>
        <div class="col-sm-6">
            <label for="reference_by" class="form-label"><b>Reference By</b></label>
            <select name="reference_by" id="reference_by" class="select form-select" data-placeholder="Select Reference">
                <option value=""></option>
                @foreach ($staffs as $staff)
                    <option value="{{ $staff->id }}"
                        {{ old('reference_by', $data->reference_by) == $staff->id ? 'selected' : '' }}>{{ $staff->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6">
            <label for="area_id" class="form-label"><b>Area</b></label>
            <select name="area_id" id="area_id" class="select form-select" data-placeholder="Select Area">
                <option value=""></option>
                @foreach ($areas as $area)
                    <option value="{{ $area->id }}"
                        {{ old('area_id', $data->area_id) == $area->id ? 'selected' : '' }}>
                        {{ $area->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6">
            <label for="territory_id" class="form-label"><b>Territory</b></label>
            <select name="territory_id" id="territory_id" class="select form-select" data-placeholder="Select Territory">
                <option value=""></option>
                @foreach ($territories as $territory)
                    <option value="{{ $territory->id }}"
                        {{ old('territory_id', $data->territory_id) == $territory->id ? 'selected' : '' }}>
                        {{ $territory->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6">
            <label for="client_category_id" class="form-label"><b>Client Type</b></label>
            <select name="client_category_id" id="client_category_id" class="select form-select"
                data-placeholder="Select Client Type">
                <option value=""></option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}"
                        {{ old('client_category_id', $data->client_category_id) == $category->id ? 'selected' : '' }}>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6">
            <label for="credit_limit" class="form-label"><b>Credit Limit</b></label>
            <input type="number" class="form-control" id="credit_limit" name="credit_limit"
                value="{{ old('credit_limit', $data->credit_limit) }}" placeholder="Credit Limit">
        </div>
        <div class="col-sm-6">
            <label for="discount" class="form-label"><b>Default Discount</b></label>
            <input type="number" class="form-control" id="discount" name="discount" placeholder="Default Discount"
                max="100" step="0.5" value="{{ old('discount', $data->discount) }}">
        </div>
    </div>
@endsection

@push('js')
    <script type="text/javascript">
        $(document).ready(function() {
            $(document).on('change', '#area_id', function(e) {
                let area_id = $(this).val();
                let url = "{{ Route('admin.client.edit', $data->id) }}";
                $.ajax({
                    url: url,
                    type: "POST",
                    data: {
                        _method: 'GET',
                        area_id: area_id
                    },
                    success: (response) => {
                        if (response.status == 'success') {
                            $('#territory_id option').remove();
                            $('#territory_id').append('<option value=""></option>');
                            $.each(response.territories, function(key, value) {
                                var option =
                                    `<option value="${value.id}">${value.name}</option>`;
                                $('#territory_id').append(option);
                            });
                        }
                    }
                });
            });
        })
    </script>
@endpush
