<?php

namespace App;

use App\Models\AdminMenu;
use App\Models\AdminMenuAction;
use App\Models\StaticSiteItem;
use App\Models\Testimonial;
use App\Services\ActionButtons\ActionButtons;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Intervention\Image\Facades\Image;
use Spatie\Permission\Models\Permission;
use Yajra\DataTables\Facades\DataTables;

class HelperClass
{
    public static function convertNumber($num)
    {
        $ones = [
            0 => '',
            1 => 'one',
            2 => 'two',
            3 => 'three',
            4 => 'four',
            5 => 'five',
            6 => 'six',
            7 => 'seven',
            8 => 'eight',
            9 => 'nine',
            10 => 'ten',
            11 => 'eleven',
            12 => 'twelve',
            13 => 'thirteen',
            14 => 'fourteen',
            15 => 'fifteen',
            16 => 'sixteen',
            17 => 'seventeen',
            18 => 'eighteen',
            19 => 'nineteen'
        ];

        $tens = [
            0 => '',
            2 => 'twenty',
            3 => 'thirty',
            4 => 'forty',
            5 => 'fifty',
            6 => 'sixty',
            7 => 'seventy',
            8 => 'eighty',
            9 => 'ninety'
        ];

        $higherUnits = [
            1 => 'thousand',
            2 => 'lakh',
            3 => 'crore'
        ];

        if ($num == 0) {
            return 'zero';
        }

        // Split number into groups of 2 or 3 digits for Indian system (lakhs, crores)
        $groups = [];
        while ($num > 0) {
            if (count($groups) == 1) {
                $groups[] = $num % 100; // Group of two digits for thousands
                $num = (int)($num / 100);
            } else {
                $groups[] = $num % 1000; // Groups of three digits for hundreds, lakhs, crores
                $num = (int)($num / 1000);
            }
        }

        // Convert each group into words
        $words = [];
        foreach ($groups as $index => $group) {
            if ($group == 0) {
                continue;
            }

            $groupWords = '';

            // Handle hundreds place
            if ($group >= 100) {
                $groupWords .= $ones[(int)($group / 100)] . ' hundred ';
                $group %= 100;
            }

            // Handle tens and ones
            if ($group >= 20) {
                $groupWords .= $tens[(int)($group / 10)] . ' ' . $ones[$group % 10];
            } else {
                $groupWords .= $ones[$group];
            }

            // Add the scale (thousand, lakh, crore)
            if ($index > 0) {
                $groupWords .= ' ' . $higherUnits[$index] . ' ';
            }

            $words[] = $groupWords;
        }

        return implode(' ', array_reverse($words));
    }

    public static function resourceDataView($model, string|NULL $image_column, array|NULL $addition_btns, string $route_path, string|NULL $title, string|array|NULL $relation_data = null, $edit = null)
    {
        if (request()->ajax()) {
            $type = request('type');
            if (!empty($type) && $type == 'trash') {
                $model->onlyTrashed();
            }
            $datatables_eloquent = DataTables::eloquent($model);
            $datatables_eloquent->addIndexColumn();
            $datatables_eloquent->addColumn('checkbox', function ($row) use ($relation_data) {
                $count = 0;
                if (is_array($relation_data)) {
                    foreach ($relation_data as $item) {
                        if (count($row->$item) > 0) {
                            $count = 1;
                        }
                    }
                } elseif (!is_null($relation_data) && count($row->$relation_data) > 0) {
                    $count = 1;
                }

                if ($count == 0) {
                    $checkbox = '<div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input ' . (!empty(request('type')) && request('type') == "trash" ? 'trash_multi_checkbox' : 'multi_checkbox') . '" id="' . $row->id . '" name="multi_checkbox[]" value="' . $row->id . '"><label for="' . $row->id . '" class="custom-control-label"></label></div>';
                    return $checkbox;
                } else {
                    return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="20" viewBox="0 0 16 20">
                                <path id="df12b5039313fc3798dfa93cfb504acd" d="M17,9V7A5,5,0,0,0,7,7V9a2.946,2.946,0,0,0-3,3v7a2.946,2.946,0,0,0,3,3H17a2.946,2.946,0,0,0,3-3V12A2.946,2.946,0,0,0,17,9ZM9,7a3,3,0,0,1,6,0V9H9Zm4.1,8.5-.1.1V17a1,1,0,0,1-2,0V15.6a1.487,1.487,0,1,1,2.1-.1Z" transform="translate(-4 -2)" fill="#9d9da6"></path>
                            </svg>';
                }
            });
            $datatables_eloquent->addColumn('status', function ($row) use ($route_path) {
                $menuAction = AdminMenuAction::where('route', "admin.{$route_path}.edit")->first();
                if ($menuAction) {
                    $currentRoutePermission = Permission::findById($menuAction->permission_id);
                    if (Route::has("admin.{$route_path}.edit") && auth()->user()->can($currentRoutePermission->name)) {
                        return '<div class="form-check form-switch"><input class="form-check-input change-status c-pointer" data-url="' . Route("admin.{$route_path}.edit", $row->id) . '" type="checkbox" name="status"' . ($row->status == 1 ? 'checked' : '') . '></div>';
                    }
                }
            });
            $datatables_eloquent->addColumn('featured', function ($row) use ($route_path) {
                $menuAction = AdminMenuAction::where('route', "admin.{$route_path}.show")->first();
                if ($menuAction) {
                    $currentRoutePermission = Permission::findById($menuAction->permission_id);
                    if (Route::has("admin.{$route_path}.show") && auth()->user()->can($currentRoutePermission->name)) {
                        return '<div class="form-check form-switch"><input class="form-check-input featured-toggle c-pointer" data-url="' . Route("admin.{$route_path}.show", $row->id) . '" type="checkbox" name="featured"' . ($row->featured == 1 ? 'checked' : '') . '></div>';
                    }
                }
            });
            $datatables_eloquent->addColumn($image_column, function ($row) use ($image_column) {
                if (file_exists($row[$image_column])) {
                    return '<img src="' . asset($row[$image_column]) . '" height="50" alt=""/>';
                }
            });
            $datatables_eloquent->addColumn('actions', function ($row) use ($addition_btns, $relation_data, $edit) {
                $type = request('type');
                $data = [
                    'id' => $row->id,
                    'edit' => !is_null($type) && $type == 'trash' ? false : true,
                ];
                $count = 0;
                if (is_array($relation_data)) {
                    foreach ($relation_data as $item) {
                        if (count($row->$item) > 0) {
                            $count = 1;
                        }
                    }
                } elseif (!is_null($relation_data) && count($row->$relation_data) > 0) {
                    $count = 1;
                }
        		$delete = $count ? 'no' : 'yes';
        		$edit = ($count && $edit === 'conditional') ? 'no' : 'yes';
                return ActionButtons::actions($data, $addition_btns, $delete, $edit);
            });
            return $datatables_eloquent->rawColumns(['checkbox', $image_column, 'status', 'featured', 'actions'])->make(true);
        }

        return view("admin.{$route_path}.index", compact('title'));
    }

    public static function testimonial()
    {
        $site_items = StaticSiteItem::select('testimonial_title', 'testimonial_image')->first();
        $testimonials = Testimonial::latest('serial')->get();
        return [
            'testimonials' => $testimonials,
            'testimonial_title' => $site_items['testimonial_title'],
            'testimonial_image' => asset($site_items['testimonial_image']),
        ];
    }

    public static function resourceDataStore(string $table, $request, array $request_data, array|NULL $files, string|NULL $file_path, string $route, array|NULL $multiple_file = NULL)
    {
        $creation_data = [];

        // push all requested post data into creation data table
        foreach ($request_data as $data) {
            $creation_data[$data] = $request[$data];
        }

        // create a slug is need a slug
        if (in_array("slug", $request_data)) {
            $creation_data["slug"] = Str::slug($request->title, "-");
        }

        if ($multiple_file && is_array($multiple_file) && $file_path) {
            foreach ($multiple_file as $file) {
                $all_file = [];

                foreach ($request->file($file) as $single_file) {
                    $all_file[] = HelperClass::saveImage($single_file, 800, $file_path);
                }

                $creation_data[$file] = json_encode($all_file);
            }
        }

        if (is_array($files) && $file_path) {
            foreach ($files as $file) {
                $file_path = HelperClass::saveImage($request->file($file), 800, $file_path);
                $creation_data[$file] = $file_path;
            }
        }

        $creation_data['created_at'] = Carbon::now();
        $creation_data['updated_at'] = Carbon::now();
        DB::table($table)->insert($creation_data);

        return redirect()->route("admin.{$route}.index")->withSuccessMessage('Created Successfully!');
    }

    public static function resourceDataEdit(string $model, string $id, string $path, string|NULL $title, array|NULL $additionalData = null)
    {
        if (request()->ajax() && request()->has('status')) {
            $data = $model::findOrFail($id);
            $data->update(['status' => !$data->status]);
            return response()->json(['status' => 'success']);
        }

        $data = $model::findOrFail($id);
        return view("admin.{$path}.edit", compact('data', 'title', 'additionalData'));
    }

    public static function resourceDataUpdate(string $table_name, string $id, $request, array $request_data, array|NULL $files, string|NULL $file_path, string $route, array|NULL $multiple_file = null)
    {
        $data = DB::table($table_name)->where('id', $id)->first();
        $get_single_data = function ($key) use ($data) {
            return $data->$key;
        };

        // if multiple file insertion requirement is available here then looping to insert.
        if (is_array($multiple_file) && $file_path) {
            foreach ($multiple_file as $file) {

                if ($request->file($file)) {
                    $get_files = json_decode($data->$file, true);

                    // Delete the previous files using previous image's file path
                    if (is_array($get_files)) {
                        foreach ($get_files as $single_file) {
                            if (file_exists($single_file)) {
                                unlink($single_file);
                            }
                        }
                    }
                }
            }
        }

        $creation_data = [];

        // push all requested post data into creation data table
        foreach ($request_data as $data) {
            $creation_data[$data] = $request[$data];
        }

        // create a slug is need a slug
        if (in_array("slug", $request_data)) {
            $creation_data["slug"] = Str::slug($request->title, "-");
        }

        // if any multiple file upload or update system is available here!
        if (is_array($multiple_file) && $file_path) {
            foreach ($multiple_file as $file) {

                // initiate a empty array to store multiple image path
                $all_file = [];

                if ($request->file($file)) {
                    foreach ($request->file($file) as $single_file) {
                        $all_file[] = HelperClass::saveImage($single_file, 800, $file_path);
                    }

                    // encode to covert a string from an array fo inserting multiple images path
                    $creation_data[$file] = json_encode($all_file);
                }
            }
        }

        // for single file upload or update here!
        if ($files && is_array($files) && $file_path) {
            foreach ($files as $file) {
                $get_file = $get_single_data($file);

                $image = $request->file($file);
                if ($image) {
                    $file_path = HelperClass::saveImage($image, 800, $file_path);
                    $creation_data[$file] = $file_path;

                    if (file_exists($get_file)) {
                        unlink($get_file);
                    }
                }
            }
        }

        // initiate lates updated date into our table row's
        $creation_data['updated_at'] = Carbon::now();

        // insert data into this table
        DB::table($table_name)->where('id', $id)->update($creation_data);

        // after successful that operation then redirect and send a success message!
        return redirect()->route("admin.{$route}.index")->withSuccessMessage('Updated Successfully!');
    }


    public static function resourceDataDelete(string $model, string $id, array|string|NULL $old_image = NULL, array|string|NULL $other_images = NULL)
    {
        // Recovery Deleted Data
        if (request()->has('recovery') && request('recovery') == 'true') {
            $data = $model::onlyTrashed()->findOrFail($id);
            $data->restore();
            return response()->json(['status' => 'success']);
        }

        // Delete Multiple Items Permanent
        if (request()->has('id') && request()->has('parmanent') && request('parmanent') == 'true') {
            foreach (request('id') as $id) {
                $data = $model::onlyTrashed()->findOrFail($id);

                if (is_array($old_image)) {
                    foreach ($old_image as $item) {
                        if (file_exists($data->$item)) {
                            unlink($data->$item);
                        }
                    }
                } elseif (!is_null($old_image) && file_exists($data->$old_image)) {
                    unlink($data->$old_image);
                }

                if (is_array($other_images)) {
                    foreach ($other_images as $item) {
                        $images = $data->$item->pluck('image')->toArray();
                        foreach ($images as $item) {
                            if (file_exists($item)) {
                                unlink($item);
                            }
                        }
                    }
                } elseif (!is_null($other_images)) {
                    $images = $data->$other_images->pluck('image')->toArray();
                    foreach ($images as $item) {
                        if (file_exists($item)) {
                            unlink($item);
                        }
                    }
                }

                $data->forceDelete();
            }
            return response()->json(['status' => 'success']);
        }

        // Delete Single Item Permanent
        if (request()->has('parmanent') && request('parmanent') == 'true') {
            $data = $model::onlyTrashed()->findOrFail($id);
            if (is_array($old_image)) {
                foreach ($old_image as $item) {
                    if (file_exists($data->$item)) {
                        unlink($data->$item);
                    }
                }
            } elseif (!is_null($old_image) && file_exists($data->$old_image)) {
                unlink($data->$old_image);
            }

            if (is_array($other_images)) {
                foreach ($other_images as $item) {
                    $images = $data->$item->pluck('image')->toArray();
                    foreach ($images as $item) {
                        if (file_exists($item)) {
                            unlink($item);
                        }
                    }
                }
            } elseif (!is_null($other_images)) {
                $images = $data->$other_images->pluck('image')->toArray();
                foreach ($images as $item) {
                    if (file_exists($item)) {
                        unlink($item);
                    }
                }
            }

            $data->forceDelete();
            return response()->json(['status' => 'success']);
        }

        // Delete Multiple Items
        if (request()->has('id')) {
            foreach (request('id') as $id) {
                $data = $model::findOrFail($id);
                $tableName = $model::getModel()->getTable();
                if (Schema::hasColumn($tableName, 'deleted_by')) {
                    $data->update(['deleted_by' => Auth::user()->id]);
                }
                $data->delete();
            }
            return response()->json(['status' => 'success']);
        }

        // Delete Single Item
        $data = $model::findOrFail($id);
        $tableName = $model::getModel()->getTable();
        if (Schema::hasColumn($tableName, 'deleted_by')) {
            $data->update(['deleted_by' => Auth::user()->id]);
        }
        $data->delete();

        return response()->json(['status' => 'success']);
    }

    // public static function resourceDataDelete(string $table_name, $request, string $id, array|NULL $files, array|NULL $multiple_file = null)
    // {
    //     // multiple id selection for deleting data are available then looping!
    //     if ($request->id) {
    //         $delete_ids = $request->id;
    //         $delete_all_data = DB::table($table_name)->whereIn('id', $delete_ids)->get();
    //         // Initialize an array of file's path for deleting files
    //         $deleting_files = [];
    //         foreach ($delete_all_data as $all_data) {
    //             if (is_array($multiple_file)) {
    //                 foreach ($multiple_file as $files) {
    //                     $files_path = json_decode($all_data->$files, true);
    //                     if (is_array($files_path)) {
    //                         $deleting_files = array_merge($deleting_files, $files_path);
    //                     }
    //                 }
    //             }
    //             if (is_array($files)) {
    //                 foreach ($files as $file) {
    //                     $deleting_files[] = $all_data->$file;
    //                 }
    //             }
    //         }

    //         foreach ($deleting_files as $single_file) {
    //             if (file_exists($single_file)) {
    //                 unlink($single_file);
    //             }
    //         }
    //         DB::table($table_name)->whereIn('id', $delete_ids)->delete();
    //         return response()->json(['status' => 'success']);
    //     }

    //     // delete single items
    //     $data = DB::table($table_name)->where('id', $id)->first();
    //     if ($files) {
    //         foreach ($files as $file) {
    //             $file_path = $data->$file;
    //             if (file_exists($file_path)) {
    //                 unlink($file_path);
    //             }
    //         }
    //     }

    //     // when multiple file path are available for deleting!
    //     if (is_array($multiple_file)) {
    //         foreach ($multiple_file as $file) {
    //             $files_path = json_decode($data->$file, true);
    //             if (is_array($files_path)) {
    //                 foreach ($files_path as $single_file_path) {
    //                     if (file_exists($single_file_path)) {
    //                         unlink($single_file_path);
    //                     }
    //                 }
    //             }
    //         }
    //     }

    //     DB::table($table_name)->where('id', $id)->delete();

    //     return response()->json(['status' => 'success']);
    // }

    public static function resourceDataSave($data, $request, array $requests_data, array|NULL $files, string|NULL $file_path)
    {
        foreach ($requests_data as $request_data) {
            $data[$request_data] = $request[$request_data];
        }

        if ($files && $file_path) {
            foreach ($files as $file) {
                $get_file = $request->file($file);
                $old_file = $data->$file;
                if ($get_file) {
                    $image_path = HelperClass::saveImage($get_file, 800, $file_path, $old_file);
                    $data[$file] = $image_path;
                }
            }
        }
        $data->save();
        return redirect()->back()->withSuccessMessage('Updated Successfully!');
    }

    public static function resourceSaveData(string $table_name, $request, array $requests_data, array|NULL $files, string|NULL $file_path)
    {
        $data  = DB::table($table_name)->latest('updated_at')->first();
        if (is_null($data)) {
            $instance_data = [];
            foreach ([...$requests_data, ...$files] as $single_data) {
                $instance_data[$single_data] = 1;
            }
            $data = DB::table($table_name)->insert($instance_data);
        }

        $updated_data = [];
        foreach ($requests_data as $request_data) {
            $updated_data[$request_data] = $request[$request_data];
        }

        if ($files && $file_path) {
            foreach ($files as $file) {
                $get_file = $request->file($file);
                if ($get_file) {
                    $image_path = HelperClass::saveImage($get_file, 'media/skill_information');
                    $updated_data[$file] = $image_path;
                }
            }
        }

        DB::table($table_name)->where('id', $data->id)->update($updated_data);
        return redirect()->back()->withSuccessMessage('Updated Successfully!');
    }

    public static function validateYoutubeVideoURL(string|NULL $url)
    {
        if (is_null($url)) return false;
        $permission = intval(env('YOUTUBE_VIDEO_VALIDATION'));
        $split_url = explode('/', $url);
        if ($permission) {
            if (in_array('www.youtube.com', $split_url) && in_array('embed', $split_url)) {
                return true;
            } else {
                return false;
            }
        } else {
            return false;
        }
    }

    public static function siteItems(string $selector)
    {
        return StaticSiteItem::select($selector)->first()->$selector;
    }

    public static function storeImage($file, $size, $path, $oldImage = NULL)
    {
        $create_path = public_path($path);
        if (!File::isDirectory($create_path)) {
            File::makeDirectory($create_path, 0777, true, true);
        }
        $file_name = Carbon::now()->toDateString() . '-' . Str::random(40);

        $original_extension = $file->getClientOriginalExtension();
        if ($original_extension == 'svg') {
            $file_name = $file_name . '.' . $original_extension;
            $file->move($path, $file_name);
            $path_file_name = $path . '/' . $file_name;
        } else {
            $ext = 'webp';
            $file_name = $file_name . '.' . $ext;
            $file = Image::make($file);
            $file->resize($size, null, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            })->stream($ext, 100);
            $path_file_name = $path . '/' . $file_name;
            $file->save($path_file_name);
        }
        if (file_exists($oldImage)) {
            unlink($oldImage);
        }
        return ['status' => 'success', 'path_name' => $path_file_name];
    }

    public static function saveImage($image, $width, $save_path, $old_image = NULL)
    {
        $path_name = NULL;
        if (isset($image)) {
            $response = HelperClass::storeImage($image, $width, $save_path, $old_image);
            if ($response['status'] == 'success') {
                $path_name =  $response['path_name'];
            } else {
                $path_name = NULL;
            }
        } else {
            $path_name = NULL;
        }
        return $path_name;
    }

    public static function stock($product_id, $store_id)
    {
        $liftings = DB::table('view_liftings')->where('store_id', $store_id)->where('product_id', $product_id)->sum('qty');
        $lifting_returns = DB::table('view_lifting_returns')->where('store_id', $store_id)->where('product_id', $product_id)->sum('qty');
        $sales = DB::table('view_sales')->where('store_id', $store_id)->where('product_id', $product_id)->sum('qty');
        $sales_returns = DB::table('view_sales_returns')->where('store_id', $store_id)->where('product_id', $product_id)->sum('qty');
        $online_sales = DB::table('view_online_sales')->where('is_stock', 1)->where('store_id', $store_id)->whereIn('status', ['On Route', 'Delivered', 'Collected', 'Returned'])->where('product_id', $product_id)->sum('qty');
        $returnedSales = DB::table('view_online_sales')->where('is_stock', 1)->where('store_id', $store_id)->whereIn('status', ['Returned'])->where('product_id', $product_id)->sum('return_quantity');
        $online_sales_damaged = DB::table('view_online_sales')->where('is_stock', 1)->where('store_id', $store_id)->whereIn('status', ['Returned'])->where('product_id', $product_id)->sum('damaged_qty');
        $transfers = DB::table('view_transfers')->where('product_id', $product_id)->where('host_id', $store_id)->sum('qty');
        $receives = DB::table('view_transfers')->where('product_id', $product_id)->where('destination_id', $store_id)->sum('qty');

        return $liftings + $sales_returns + $receives - $lifting_returns - $sales - $online_sales - $transfers - $online_sales_damaged + $returnedSales;
    }
}
