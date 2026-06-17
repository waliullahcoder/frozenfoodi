@extends('layouts.admin.edit_app')

@section('content')
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="row g-3">
                <div class="col-sm-6">
                    <label for="name" class="form-label"><b>Product Name <span class="text-danger">*</span></b></label>
                    <input type="text" id="name" class="form-control" name="name" required
                        placeholder="Product Name." value="{{ $data->name }}">
                </div>
                {{-- <div class="col-sm-6">
                    <label for="product_type" class="form-label"><b>Product Type <span class="text-danger">*</span></b></label>
                    <select name="product_type" id="product_type" class="form-select">
                        <option value="Consumer" {{ $data->product_type == 'Consumer' ? 'selected' : '' }}>Consumer
                        </option>
                        <option value="Fashion" {{ $data->product_type == 'Fashion' ? 'selected' : '' }}>Variant</option>
                    </select>
                </div> --}}
                <div class="col-sm-6">
                    <label class="form-label" for="min_order"><b>Min Order <span class="text-danger">*</span></b></label>
                    <input type="number" id="min_order" name="min_order" class="form-control" required
                        placeholder="Min Order" value="{{ $data->min_order }}" step="any">
                </div>
                {{-- <div class="col-sm-6">
                    <label class="form-label" for="alert_quantity"><b>Reorder Lavel</b></label>
                    <input type="number" id="alert_quantity" name="alert_quantity" class="form-control"
                        placeholder="Reorder Lavel" value="{{ $data->alert_quantity }}">
                </div> --}}
                <div class="col-sm-6">
                    <label for="thumbnail" class="form-label"><b>Product thumbnail <span
                                class="text-danger">(600x600)</span></b></label>
                    <input type="file" name="thumbnail" id="thumbnail" class="form-control" accept="image/*">
                    <div id="showThamb-wrapper">
                        @if (file_exists($data->thumbnail))
                            <img class="mt-2" src="{{ asset($data->thumbnail) }}" alt="" id="showThamb"
                                height="60">
                        @endif
                    </div>
                </div>
                <div class="col-sm-6">
                    <label for="more_images" class="form-label"><b>Other Images <span
                                class="text-danger">(600x600)</span></b></label>
                    <input type="file" name="more_images[]" id="more_images" class="form-control" multiple
                        accept="image/*">
                    @if (!is_null($data->more_images))
                        @php
                            $more_images = explode('|', $data->more_images);
                        @endphp
                        <div id="preview_image" class="pt-2">
                            @foreach ($more_images as $key => $image)
                                @if (file_exists($image))
                                    <img class="thumb" src="{{ asset($image) }}" alt="" height="60">
                                @endif
                            @endforeach
                        </div>
                    @else
                        <div id="preview_image" class="pt-2" style="display: none;"></div>
                    @endif
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="show_on_website"><b>Show On Website <span
                                class="text-danger">*</span></b></label>
                    <select name="show_on_website" id="show_on_website" class="form-select" required>
                        <option value="1" {{ $data->show_on_website == 1 ? 'selected' : '' }}>Yes</option>
                        <option value="0" {{ $data->show_on_website == 0 ? 'selected' : '' }}>No</option>
                    </select>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="trending"><b>Show on Homepage <span
                                class="text-danger">*</span></b></label>
                    <select name="trending" id="trending" class="form-select" required>
                        <option value="1" {{ $data->trending == 1 ? 'selected' : '' }}>Yes</option>
                        <option value="0" {{ $data->trending == 0 ? 'selected' : '' }}>No</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="row g-3">
                <div class="col-sm-6">
                    <label class="form-label" for="parent_category"><b>Parent Category <span
                                class="text-danger">*</span></b></label>
                    <select name="category_id" id="parent_category" class="select form-select" required
                        data-placeholder="Select Category..">
                        @foreach ($parent_categories as $key => $category)
                            <option value="{{ $category->id }}" {{ $category->id == $parent_id ? 'selected' : '' }}>
                                {{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="child_category"><b>Child Category</b></label>
                    <select name="category_id" id="child_category" class="select form-select" data-placeholder="Choose..">
                        <option value="" selected disabled></option>
                        @foreach ($child_categories as $key => $category)
                            <option value="{{ $category->id }}" {{ $category->id == $child_id ? 'selected' : '' }}>
                                {{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="subchild_category"><b>Subchild Category</b></label>
                    <select name="category_id" id="subchild_category" class="select form-select"
                        data-placeholder="Choose..">
                        <option value="" selected disabled></option>
                        @foreach ($subchild_categories as $key => $category)
                            <option value="{{ $category->id }}" {{ $category->id == $subchild_id ? 'selected' : '' }}>
                                {{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="code"><b>Code</b></label>
                    <input type="text" name="code" id="code" class="form-control" placeholder="Code"
                        value="{{ $data->code }}">
                    @if (file_exists($data->thumbnail))
                        <div class="mt-2" style="height: 60px;"></div>
                    @endif
                </div>
                {{-- <div class="col-sm-6">
                    <label class="form-label" for="video"><b>Upload Product Video : <span
                                class="text-danger ms-2">{{ $data->video ? ' Has a Video' : '' }}</span>
                        </b></label>
                    <input type="file" id="video" name="video" class="form-control" accept="video/*">
                </div> --}}
                {{-- <div class="col-sm-6">
                    <label class="form-label" for="video_id"><b>Product Video Url</b></label>
                    <input type="text" id="video_id" name="video_id" class="form-control"
                        placeholder="Youtube Video ID" value="{{ $data->video_id }}">
                    @if (file_exists($data->thumbnail))
                        <div class="mt-2" style="height: 60px;"></div>
                    @endif
                </div> --}}
                <div class="col-sm-4">
                    <label class="form-label" for="serial"><b>Serial</b></label>
                    <input type="number" id="serial" name="serial" class="form-control" placeholder="Serial"
                        value="{{ $data->serial }}">
                </div>
                <div class="col-sm-4">
                    <label class="form-label" for="allowed_investor"><b>Share Quantity</b></label>
                    <input type="number" id="allowed_investor" name="allowed_investor" class="form-control"
                        placeholder="Share Quantity" value="{{ $data->allowed_investor }}">
                </div>
                <div class="col-sm-4">
                    <label class="form-label" for="shared_profit"><b>Share Profit</b></label>
                    <input type="number" id="shared_profit" name="shared_profit" class="form-control" step="any"
                        placeholder="Share Profit" value="{{ $data->shared_profit }}">
                </div>
            </div>
        </div>
        <div class="col-12" id="vendors_area">
            <label class="form-label" for="vendors"><b>Select Vendor</b></label>
            <select name="vendor_id[]" id="vendor_id" class="select form-select" data-placeholder="Select Vendor.."
                multiple>
                <option value=""></option>
                @foreach ($vendors as $vendor)
                    <option value="{{ $vendor->id }}"
                        {{ in_array($vendor->id, $data->vendors->pluck('vendor_id')->toArray()) ? 'selected' : '' }}>{{ $vendor->name }}
                    </option>
                @endforeach
            </select>
            <div id="vendor_price_area">
                <table class="table table-bordered align-middle mb-0 mt-4" id="vendor_price_table">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th>Purchase Price</th>
                            <th>Dealer Price</th>
                            <th>Retail Price</th>
                            <th>Retail Discount</th>
                            <th>CTN Size</th>
                        </tr>
                    </thead>
                    <tbody id="vendor_prices">
                        <tr>
                            <td>
                                <input type="number" class="form-control" name="lifting_price" min="0"
                                    step="any" value="{{ @$data->price->lifting_price }}">
                            </td>
                            <td>
                                <input type="number" class="form-control" name="sale_price" min="0"
                                    step="any" value="{{ @$data->price->sale_price }}">
                            </td>
                            <td>
                                <input type="number" class="form-control" name="online_price" min="0"
                                    step="any" value="{{ @$data->price->online_price }}">
                            </td>
                            <td>
                                <input type="number" class="form-control" name="discount_tk" min="0"
                                    step="any" value="{{ @$data->price->discount_tk }}">
                            </td>
                            <td>
                                <input type="number" class="form-control" name="ctn_size" min="0"
                                    step="any" value="{{ @$data->ctn_size }}">
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="col-12" id="attribute_area">
            <label class="form-label" for="attribute_id"><b>Measurement Unit</b></label>
            @php
                $attribute_ids = [];
            @endphp
            @if (!is_null($data->choice_options))
                @foreach (json_decode($data->choice_options) as $key => $choice)
                    @php
                        $attribute_ids[] = $choice->attribute_id;
                    @endphp
                @endforeach
            @endif
            <select name="attribute_id" id="attribute_id" class="form-control select"
                data-placeholder="Choose Attributes" {{ $data->product_type == 'Fashion' ? 'required multiple' : '' }}>
                <option value=""></option>
                @if ($data->product_type == 'Fashion')
                    @foreach ($attributes->where('type', 'Fashion') as $key => $attribute)
                        <option value="{{ $attribute->id }}"
                            {{ in_array($attribute->id, $attribute_ids) ? 'selected' : '' }}>{{ $attribute->name }}
                        </option>
                    @endforeach
                @else
                    @foreach ($attributes->where('type', 'Consumer') as $key => $attribute)
                        <option value="{{ $attribute->id }}"
                            {{ $attribute->id == $data->attribute_id ? 'selected' : '' }}>{{ $attribute->name }}</option>
                    @endforeach
                @endif
            </select>
            <div class="pt-3 customer_choice_options" id="customer_choice_options"
                style="display: {{ !is_null($data->choice_options) && count(json_decode($data->choice_options)) > 0 ? 'block' : 'none' }};">
                @if (!is_null($data->choice_options) && count(json_decode($data->choice_options)) > 0)
                    @foreach (json_decode($data->choice_options) as $key => $choice)
                        @php
                            $attribute = \App\Models\Attribute::find($choice->attribute_id);
                        @endphp
                        <div class="mb-3 row g-3 attribute_parent attribute_parent_{{ $choice->attribute_id }}">
                            <div class="col-md-3">
                                <input type="hidden" name="choice_no[]" value="{{ $choice->attribute_id }}">
                                <input type="text" class="form-control" name="choice[]"
                                    value="{{ $attribute->name }}" placeholder="{{ __('Choice Title') }}" readonly>
                            </div>
                            <div class="col-md-9">
                                <select class="form-control select attribute_choice"
                                    data-placeholder="Select {{ $attribute->name }}"
                                    name="choice_options_{{ $choice->attribute_id }}[]" multiple>
                                    @foreach ($attribute->values as $key => $value)
                                        <option value="{{ $value->value }}" title="{{ $value->value }}"
                                            {{ in_array($value->value, $choice->values) ? 'selected' : '' }}>
                                            {{ $value->value }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
            <div class="pt-3">
                <div class="sku_combination" id="sku_combination">
                    @if (!is_null($data->choice_options) && count(json_decode($data->choice_options)) > 0)
                        <table class="table table-bordered mb-0 align-middle">
                            <thead>
                                <tr>
                                    <td class="text-center">
                                        {{ __('Variant') }}
                                    </td>
                                    <td class="text-center">
                                        {{ __('Variant Lifting Price') }}
                                    </td>
                                    <td class="text-center">
                                        {{ __('Variant Sale Price') }}
                                    </td>
                                    <td class="text-center">
                                        {{ __('Discount') }}
                                    </td>
                                    <td class="text-center">
                                        {{ __('SKU') }}
                                    </td>
                                    <td class="text-center">
                                        {{ __('Photo') }}
                                    </td>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($data->sku as $sku)
                                    <tr class="variant">
                                        <td>
                                            <label class="control-label">{{ $sku->variant }}</label>
                                        </td>
                                        <td>
                                            <input type="number" name="lifting_price_{{ $sku->variant }}"
                                                value="{{ $sku->lifting_price }}" min="0" step="0.01"
                                                class="form-control" required>
                                        </td>
                                        <td>
                                            <input type="number" name="price_{{ $sku->variant }}"
                                                value="{{ $sku->price }}" min="0" step="0.01"
                                                class="form-control" required>
                                        </td>
                                        <td>
                                            <input type="number" name="discount_tk_{{ $sku->variant }}"
                                                value="{{ $sku->discount_tk }}" min="0" step="0.01"
                                                class="form-control" required>
                                        </td>
                                        <td>
                                            <input type="text" name="sku_{{ $sku->variant }}" readonly
                                                value="{{ $sku->sku }}" class="form-control">
                                        </td>
                                        <td>
                                            <input type="file" name="img_{{ $sku->variant }}" class="form-control"
                                                accept="image/*">
                                            @if (file_exists($sku->image))
                                                <img class="flex-shrink-0" src="{{ asset($sku->image) }}" height="40"
                                                    alt="">
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-12">
            <label for="short_description" class="form-label"><b>Short Description</b></label>
            <textarea name="short_description" id="short_description" class="short_description" cols="30" rows="10">{!! $data->short_description !!}</textarea>
        </div>
        <div class="col-12">
            <label for="description" class="form-label"><b>Long Description</b></label>
            <textarea name="description" id="description" class="description" cols="30" rows="10">{!! $data->description !!}</textarea>
        </div>
        <div class="col-12">
            <label for="additional_info" class="form-label"><b>Additional Information</b></label>
            <textarea name="additional_info" id="additional_info" class="description" cols="30" rows="10">{!! $data->additional_info !!}</textarea>
        </div>
        <div class="col-12">
            <label for="meta_title" class="form-label"><b>SEO Title</b></label>
            <input type="text" id="meta_title" name="meta_title" class="form-control" placeholder="SEO Title"
                value="{{ $data->meta_title }}">
        </div>
        <div class="col-12">
            <label for="meta_keyword" class="form-label"><b>SEO Keyword</b></label>
            <textarea name="meta_keyword" id="meta_keyword" cols="30" rows="4" class="form-control"
                placeholder="SEO Keyword">{{ $data->meta_keyword }}</textarea>
        </div>
        <div class="col-12">
            <label for="meta_description" class="form-label"><b>SEO Description</b></label>
            <textarea name="meta_description" id="meta_description" cols="30" rows="4" class="form-control"
                placeholder="SEO Description">{{ $data->meta_description }}</textarea>
        </div>
    </div>
    <div id="fashion_attributes" class="d-none">
        @foreach ($attributes->where('type', 'Fashion') as $key => $attribute)
            <option value="{{ $attribute->id }}">{{ $attribute->name }}</option>
        @endforeach
    </div>
    <div id="consumer_attributes" class="d-none">
        @foreach ($attributes->where('type', 'Consumer') as $key => $attribute)
            <option value="{{ $attribute->id }}">{{ $attribute->name }}</option>
        @endforeach
    </div>
@endsection

@push('js')
    <script type="text/javascript">
        $(document).ready(function() {
            // Thumbail Image Preview
            function readFile(input) {
                let reader = new FileReader();
                reader.onload = (e) => {
                    $('#showThamb').attr('src', e.target.result);
                    $('#showThamb-wrapper').show();
                }
                reader.readAsDataURL(input.files[0]);
            }
            $(document).on('change', '#thumbnail', function(event) {
                readFile(this);
            });

            // Manage Product Prices
            $('#regular_price').on('wheel keyup change', function(event) {
                var regular_price = $("#regular_price").val();
                var discount = $("#discount").val();
                var sale_price = regular_price - (regular_price * (discount / 100));

                $("#sale_price").val(sale_price);
            });
            $('#discount').on('wheel keyup change', function(event) {
                var regular_price = $("#regular_price").val();
                var discount = $("#discount").val();
                var dis_price = regular_price * (discount / 100);
                var sale_price = regular_price - (regular_price * (discount / 100));

                $("#discount_tk").val(Math.ceil(dis_price));
                $("#sale_price").val(Math.ceil(sale_price));
            });
            $('#discount_tk').on('wheel keyup change', function(event) {
                var regular_price = $("#regular_price").val();
                var discount_tk = $("#discount_tk").val();
                var sale_price = regular_price - discount_tk;
                var discount = (discount_tk * 100) / regular_price;

                $("#discount").val(Math.ceil(discount));
                $("#sale_price").val(sale_price);
            });
            $('#sale_price').on('wheel keyup change', function(event) {
                var regular_price = $("#regular_price").val();
                var sale_price = $("#sale_price").val();
                var discount_tk = $("#discount_tk").val();
                var diff = regular_price - sale_price;
                var discount = (diff / regular_price) * 100;
                if (regular_price == '') {
                    discount = 0;
                    diff = 0;
                    // regular_price = sale_price;
                }
                $("#discount").val(Math.ceil(discount));
                $("#discount_tk").val(diff);
                // $("#regular_price").val(regular_price);
            });

            // More Images Preview
            $(document).on('change', '#more_images', function() {
                $('#preview_image').html('');
                if (window.File && window.FileReader && window.FileList && window.Blob) {
                    var data = $(this)[0].files;
                    $.each(data, function(index, file) {
                        if (/(\.|\/)(gif|jpe?g|png)$/i.test(file.type)) {
                            var fRead = new FileReader();
                            fRead.onload = (function(file) {
                                return function(e) {
                                    var img = $('<img/>').addClass('thumb').attr('src',
                                        e.target.result).height(50);
                                    $('#preview_image').append(img);
                                };
                            })(file);
                            fRead.readAsDataURL(file);
                        }
                    });
                    $('#preview_image').show();
                } else {
                    alert("Your browser doesn't support File API!");
                }
            });

            // Append Child Categories Ajax
            $(document).on('change', '#parent_category', function(event) {
                event.preventDefault();
                let id = $(this).val();
                let url = "{{ Route('admin.product.edit', $data->id) }}";
                $.ajax({
                    url: url,
                    type: "POST",
                    data: {
                        _method: 'GET',
                        getCategories: 'true',
                        id: id
                    },
                    success: (response) => {
                        if (response.status == 'success') {
                            $('#subchild_category').empty();
                            $('#child_category').empty();
                            $('#child_category').append(
                                '<option value="" disabled selected> Choose.. </option>');
                            $.each(response.child_categories, function(key, value) {
                                $('#child_category').append('<option value="' + value
                                    .id + '">' + value.name + '</option>');
                            });
                        }
                    }
                });
            });

            // Append SubChild Categories Ajax
            $(document).on('change', '#child_category', function(event) {
                event.preventDefault();
                let id = $(this).val();
                let url = "{{ Route('admin.product.create') }}";
                $.ajax({
                    url: url,
                    type: "POST",
                    data: {
                        _method: 'GET',
                        id: id
                    },
                    success: (response) => {
                        if (response.status == 'success') {
                            $('#subchild_category').empty();
                            $('#subchild_category').append(
                                '<option value="" disabled selected> Choose.. </option>');
                            $.each(response.child_categories, function(key, value) {
                                $('#subchild_category').append('<option value="' + value
                                    .id + '">' + value.name + '</option>');
                            });
                        }
                    }
                });
            });

            $(document).on('change', '#vendors', function(e) {
                var vendor_id = $(this).val();
                var vendor_name = $(this).text();
                let html =
                    `<tr>
                        <td>
                            <input type="hidden" name="vendor_id[]" id="vendor_'${vendor_id}" value="${vendor_id}">
                            <div class="input-group">
                                <button type="button" data-id="${vendor_id}" data-name="${vendor_name}" class="vendor-remove input-group-text bg-danger border-danger text-white"><i class="far fa-trash-alt"></i></button>
                                <input type="text" class="form-control ps-3" value="${vendor_name}" readonly placeholder="Vendor Name">
                            </div>
                        </td>
                        <td>
                            <input type="number" class="form-control" name="lifting_price[]" min="0" value="0" step="any" required>
                        </td>
                        <td>
                            <input type="number" class="form-control" name="sale_price[]" min="0" value="0" step="any" required>
                        </td>
                        <td>
                            <input type="number" class="form-control" name="online_price[]" min="0" value="0" step="any" required>
                        </td>
                        <td>
                            <input type="number" class="form-control" name="ctn_size[]" min="0" value="0" step="any" required>
                        </td>
                    </tr>`;

                if ($('#vendor_prices tr').length > 0) {
                    $('#vendor_price_area').show();
                } else {
                    $('#vendor_price_area').hide();
                }
            });

            $(document).on('click', '.vendor-remove', function(e) {
                e.preventDefault();
                let vendor_id = $(this).data('id');
                let vendor_name = $(this).data('name');
                $('#vendors').append('<option value="' + vendor_id + '"> ' + vendor_name + ' </option>');
                $(this).closest('tr').remove();
            });

            $(document).on('change', '#product_type', function(e) {
                e.preventDefault();
                let type = $(this).val();
                var fashion_attr = $('#fashion_attributes').html();
                var consumer_attr = $('#consumer_attributes').html();
                if (type == 'Fashion') {
                    $('#attribute_id').html('');
                    $('#attribute_id').append(fashion_attr);
                    $('#attribute_id').attr('multiple', true);
                    $('#vendor_price_area').hide();
                    $('#vendor_prices').html('');
                    $('#vendor_price_area').hide();
                    calculateAttr();
                    update_sku();
                } else {
                    $('#attribute_id').html('');
                    $('#vendor_price_area').show();
                    $('#attribute_id').append(consumer_attr);
                    $('#attribute_id').attr('multiple', false);
                    $('#customer_choice_options').html('');
                    $('#customer_choice_options').hide();
                    $('#sku_combination').html('');
                }
                $('.select').select2({
                    allowClear: true,
                });
            });

            $(document).on('change', '#attribute_id', function() {
                let product_type = $('#product_type').val();
                if (product_type == 'Fashion') {
                    calculateAttr();
                    update_sku();
                } else {
                    $('#customer_choice_options').html('');
                }
            });

            function calculateAttr() {
                var elements = '';
                $.each($("#attribute_id option:selected"), function(j, attribute) {
                    if (j == 0) {
                        elements += '.attribute_parent';
                    }
                    elements += ':not(.attribute_parent_' + $(attribute).val() + ')';
                    flag = false;
                    $('input[name="choice_no[]"]').each(function(i, choice_no) {
                        if ($(attribute).val() == $(choice_no).val()) {
                            flag = true;
                        }
                    });
                    if (!flag) {
                        add_more_customer_choice_option($(attribute).val(), $(attribute).text());
                    }
                });
                if (elements == '') {
                    $('.attribute_parent').remove();
                }
                $(elements).remove();
            };

            function add_more_customer_choice_option(i, name) {
                let url = "{{ Route('admin.product.create') }}";
                $.ajax({
                    type: "POST",
                    url: url,
                    data: {
                        _method: 'GET',
                        choices: true,
                        attribute_id: i,
                    },
                    success: function(data) {
                        var obj = JSON.parse(data);
                        $('#customer_choice_options').append(
                            `<div class="mb-3 row g-3 attribute_parent attribute_parent_${i}">
                                <div class="col-md-3">
                                    <input type="hidden" name="choice_no[]" value="${i}">
                                    <input type="text" class="form-control" name="choice[]" value="${name}" placeholder="Choice Title" readonly>
                                </div>
                                <div class="col-md-9">
                                    <select class="form-control select attribute_choice" data-placeholder="Select ${name}" name="choice_options_${i}[]" multiple>
                                        ${obj}
                                    </select>
                                </div>
                            </div>`);
                        $('#customer_choice_options').show();
                        $('.select').select2({
                            allowClear: true,
                        });
                    }
                });
            }

            $(document).on("change", ".attribute_choice", function() {
                update_sku();
            });

            function update_sku() {
                let url = "{{ Route('admin.product.create') }}";
                var formData = $('#update_form').serializeArray();
                // Push a new key-value pair to the serialized data
                formData.push({
                    name: '_method',
                    value: 'GET',
                }, {
                    name: 'get_sku',
                    value: true,
                }, );
                var serializedData = $.param(formData);
                $.ajax({
                    type: "POST",
                    url: url,
                    data: serializedData,
                    success: function(data) {
                        $('#sku_combination').html(data);
                    }
                });
            }
        });
    </script>
@endpush
