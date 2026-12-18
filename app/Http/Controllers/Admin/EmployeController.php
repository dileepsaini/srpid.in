<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Action;
use App\Models\Admin;
use App\Models\Student;
use DB;
use Log;
use Illuminate\Support\Facades\File;
use ZipArchive;
use Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class EmployeController extends Controller
{
    protected $pageTitle;

    public function __construct()
    {
        $this->pageTitle = 'All Student';
    }

    protected function getEmploye()
    {
        return Student::searchable(['name', 'mobile', 'email', 'address'], false)->orderBy('id', 'desc');
    }

   public function index(Request $request)
{
    $pageTitle = "Student List";
    $adminId = auth()->guard('admin')->id();
    $admins  = Admin::find($adminId);

    $allowedFields = array_filter(explode(',', $admins->fields ?? ''));
    

    // Queries for $distinctClasses and $all_school moved below AJAX block

    if ($request->has('get_students')) {
        $query = Student::where('deleted', 0);
        if ($adminId != 1) {
            $query->where('school_id', $adminId);
        }
        if ($request->school_id) {
            $schools = is_array($request->school_id) ? $request->school_id : [$request->school_id];
            $schools = array_filter($schools, fn($v) => $v !== '' && $v !== null);
            if (!empty($schools)) {
                $query->whereIn('school_id', $schools);
            }
        }
        if ($request->class) {
            $classes = is_array($request->class) ? $request->class : [$request->class];
            $classes = array_filter($classes, fn($v) => $v !== '' && $v !== null);
            if (!empty($classes)) {
                $query->whereIn('class', $classes);
            }
        }
        $studentsList = $query->select('id', 'student_name')
            ->whereNotNull('student_name')
            ->where('student_name', '!=', '')
            ->distinct()
            ->orderBy('student_name')
            ->get();

        return response()->json(['students' => $studentsList]);
    }

    if ($request->ajax()) {
        $students = DB::table('tbl_student')
            ->leftJoin('admins', 'admins.id', '=', 'tbl_student.school_id')
            ->select(array_merge(
                array_map(fn($field) => "tbl_student.$field", $allowedFields),
                ['tbl_student.id', 'admins.name as school_name']
            ))
            ->orderBy('tbl_student.id', 'desc');

           $students->where('tbl_student.deleted', 0);
        if ($adminId != 1) {
            $students->where('tbl_student.school_id', $adminId);
        }

        $select_school = $request->filter['select_school'] ?? [];
        if (!is_array($select_school)) $select_school = [$select_school];
        $select_school = array_filter($select_school, function($value) { return $value !== '' && $value !== null; });
        if (!empty($select_school)) {
            $students->whereIn('tbl_student.school_id', $select_school);
        }

        $select_class = $request->filter['select_class'] ?? [];
        if (!is_array($select_class)) $select_class = [$select_class];
        $select_class = array_filter($select_class, function($value) { return $value !== '' && $value !== null; });
        if (!empty($select_class)) {
            $students->whereIn('tbl_student.class', $select_class);
        }

        $select_status = $request->filter['select_status'] ?? [];
        if (!is_array($select_status)) $select_status = [$select_status];
        $select_status = array_filter($select_status, function($value) { return $value !== '' && $value !== null; });
        if (!empty($select_status)) {
            if (in_array('0', $select_status) && ! in_array('1', $select_status)) {
                $students->whereNull('tbl_student.profile');
            } elseif (! in_array('0', $select_status) && in_array('1', $select_status)) {
                $students->whereNotNull('tbl_student.profile');
            }
        }

        $select_student = $request->filter['select_student'] ?? [];
        if (!is_array($select_student)) $select_student = array_filter([$select_student]);
        $select_student = array_filter($select_student, fn($value) => $value !== '' && $value !== null);
        
        $search_name = $request->filter['search_name'] ?? $request->input('search_name');
        
        if (!empty($select_student)) {
            $students->whereIn('tbl_student.student_name', $select_student);
        } elseif (!empty($search_name)) {
            $students->where('tbl_student.student_name', 'LIKE', '%' . trim($search_name) . '%');
        }

        if ($request->has('mobile')) {
            $page = $request->input('page', 1);
            $perPage = 60;

            // Pagination
            $data = $students->skip(($page - 1) * $perPage)->take($perPage)->get();

            foreach ($data as $student) {
                $actions = '';
                if (permit('admin.student.edit')) {
                    $actions .= '<a href="' . route('admin.student.edit', $student->id) . '" class="btn btn-sm btn-primary">Edit</a>';
                }
                if (permit('admin.student.delete')) {
                    $actions .= '<a href="' . route('admin.student.delete', $student->id) . '" class="btn btn-sm btn-danger mx-2" onclick="return confirm(\'Are you sure?\')">Delete</a>';
                }
                $student->action = $actions;
            }

            return response()->json(['data' => $data]);
        }

        $filteredStudentCount = (clone $students)->count('tbl_student.id');

        return datatables()->of($students)
            ->filterColumn('student_name', function($query, $keyword) {
                $query->where('tbl_student.student_name', 'LIKE', "%{$keyword}%");
            })
            ->addColumn('action', function ($row) {
                $actions = '';
                if (permit('admin.student.edit')) {
                    $actions .= '<a href="' . route('admin.student.edit', $row->id) . '" class="btn btn-sm btn-primary">Edit</a>';
                }
                if (permit('admin.student.delete')) {
                    $actions .= '<a href="' . route('admin.student.delete', $row->id) . '" class="btn btn-sm btn-danger mx-2" onclick="return confirm(\'Are you sure?\')">Delete</a>';
                }
                return $actions;
            })
            ->rawColumns(['action'])
            ->with('filteredStudentCount', $filteredStudentCount)
            ->make(true);
    }
    if ($adminId != 1) {
        $distinctClasses = Student::select(DB::raw('MIN(id) as id'), 'class')
            ->whereNotNull('class')
            ->where('school_id', $adminId)
            ->groupBy('class')
            ->orderBy('class')
            ->get();

        $all_school = Admin::where('status', 1)->where('id', $adminId)->get();
    } else {
        $all_school = Admin::where('status', 1)->get();
        $distinctClasses = Student::select(DB::raw('MIN(id) as id'), 'class')
            ->whereNotNull('class')
            ->groupBy('class')
            ->orderBy('class')
            ->get();
    }

    $studentCountsQuery = Student::where('deleted', 0);
    if ($adminId != 1) {
        $studentCountsQuery->where('school_id', $adminId);
    }
    $studentCounts = [
        'total' => (clone $studentCountsQuery)->count(),
        'completed' => (clone $studentCountsQuery)->whereNotNull('profile')->where('profile', '!=', '')->count(),
        'incomplete' => (clone $studentCountsQuery)->where(function ($query) {
            $query->whereNull('profile')->orWhere('profile', '=', '');
        })->count(),
    ];

    $studentsQuery = Student::where('deleted', 0);
    if ($adminId != 1) {
        $studentsQuery->where('school_id', $adminId);
    }
    $all_students = $studentsQuery->select('id', 'student_name')
        ->whereNotNull('student_name')
        ->where('student_name', '!=', '')
        ->distinct()
        ->orderBy('student_name')
        ->get();

    if (!empty($admins->name)) {
         array_unshift($allowedFields, 'school_name');
    }

    $allowedFields = array_unique($allowedFields);

    return view('admin.student.index', compact('pageTitle', 'allowedFields', 'all_school', 'distinctClasses', 'all_students', 'studentCounts'));
}


    public function importAll()
    {
        $pageTitle = 'Import Student';
        $adminId = auth()->guard('admin')->id();
        if($adminId == 1){
                    $schools   = Admin::where('status', 1)->get();

        }else{
                     $schools   = Admin::where('status', 1)->where('id',$adminId)->get();

        }
        $admins  = Admin::find($adminId);
        $allowedFields = array_filter(explode(',', $admins->fields ?? ''));
        return view('admin.student.import', compact('pageTitle', 'schools','allowedFields'));
    }

    public function downloadPhotos(Request $request)
    {
        if (auth()->guard('admin')->user()->role_id == 2 || auth()->guard('admin')->id() != 1) {
            abort(403, 'Unauthorized action.');
        }
        
     
        $filter = $request->filter ?? [];
  
        $students = Student::query();
        $students->where('deleted', 0);
       $getschool_name = '';
        if (!empty($filter['school_id'])) {
            $students->whereIn('school_id', $filter['school_id']);
            
            $school_name = Admin::find($filter['school_id']);
              $getschool_name = $school_name->pluck('name');
        }else{
             $getschool_name = 'student_profiles';
        }

        if (!empty($filter['class'])) {
            $students->whereIn('class', $filter['class']);
        }

        $students = $students->get();
      
    //   echo '<pre>';
    //   print_r($students);
    //   echo '</pre>';die;
        
        $zipFolder = public_path('zip');
       
     

        
        
        $zipFileName = $getschool_name .'_'. time() . '.zip';
        $zipPath = $zipFolder . DIRECTORY_SEPARATOR . $zipFileName;
        
        if (!File::exists($zipFolder)) {
            File::makeDirectory($zipFolder, 0775, true);
        }
        
        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE)) {
            foreach ($students as $student) {
                if ($student->profile) {
                    $imagePath = public_path('students/' . $student->profile);
        
                    if (file_exists($imagePath)) {
                        $zip->addFile($imagePath, $student->profile);
                        Log::info("Added to ZIP: " . $imagePath);
                    } else {
                        Log::warning("Not found: " . $imagePath);
                    }
                }
            }
        
            $zip->close();
        } else {
            return response()->json(['error' => 'Could not create ZIP file.'], 500);
        }
        
        
    
        
        if (!file_exists($zipPath)) {
            Log::error('ZIP NOT FOUND at: ' . $zipPath);
            return response()->json(['error' => 'ZIP file not found after creation.'], 500);
        }
            // DD($zipPath);
        return response()->json([
            'success' => true,
            'url' => asset('zip/' . $zipFileName),
            'path' => $zipPath
        ]);

    }


    public function bulkDelete(Request $request)
    {
        abort_unless(permit('admin.student.bulkDelete'), 403);

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct'],
        ]);

        $adminId = auth()->guard('admin')->id();
        $query = Student::whereIn('id', $validated['ids'])->where('deleted', 0);
        if ($adminId != 1) {
            $query->where('school_id', $adminId);
        }

        $deletedCount = $query->update(['deleted' => 1]);

        return response()->json([
            'message' => $deletedCount
                ? $deletedCount . ' student(s) deleted successfully.'
                : 'No active students found in your school for the selected IDs.',
            'deleted_count' => $deletedCount,
        ]);
    }



    public function getSchool(Request $request)
    {

        $school = Admin::find($request->id);

        return response()->json($school, 200);
    }
    public function edit($id)
    {
        $pageTitle     = "Update Student";
        $adminId       = auth()->guard('admin')->id();
       
       $student       = Student::find($id);
        
        $get_school_id = 0;
        if($student){
            $get_school_id = $student->school_id;
        }else{
              $get_school_id = $adminId;
        }

      
       $admin         = Admin::find($get_school_id);
        $allowedFields = array_filter(explode(',', $admin->fields ?? ''));
       
        //  DD($student);
        return view('admin.student.edit', compact('pageTitle', 'allowedFields', 'student'));
    }

    public function create(Request $request)
    {
        $school_id = $request->school_id;
        $pageTitle     = "Add Student";
        $adminId       = auth()->guard('admin')->id();
        $admin         = Admin::find($school_id);
        $allowedFields = array_filter(explode(',', $admin->fields ?? ''));
        return view('admin.student.create', compact('pageTitle', 'allowedFields','school_id'));
    }

    public function studentCSV(Request $request)
    {
        $pageTitle = $this->pageTitle;
         $students = Student::query();
        $students->where('deleted', 0);
        // Correct keys from $request->filter
        $filter = $request->filter ?? [];

        $school_ids = $filter['school_id'] ?? [];
        if (!empty($school_ids)) {
            $students->whereIn('school_id', $school_ids);
        }

        $class_list = $filter['class'] ?? [];
        if (!empty($class_list)) {
            $students->whereIn('class', $class_list);
        }

        $students = $students->get();

        $filename  = $this->downloadCsv($pageTitle, $students);
        return response()->download(...$filename);
    }

    protected function downloadCsv($pageTitle, $data)
    {

        $adminId     = auth()->guard('admin')->id();
        $get_student = Admin::find($adminId);

        // Get allowed fields for this admin (as array)
        $allowedFields = array_filter(explode(',', $get_student->fields ?? ''));

        // Force add all image fields for easy cross-referencing
        $imageFields = ['profile', 'father_image', 'mother_image', 'guardian_image', 'studen_signature', 'employe_signature'];
        foreach ($imageFields as $imgF) {
            if (!in_array($imgF, $allowedFields)) {
                $allowedFields[] = $imgF;
            }
        }

        // Human-readable column titles
        $fieldLabels = [
            'student_name' => 'Student Name',
            'profile'      => 'Student Profile',
            'mobile'       => 'Phone Number',
            'email_id'     => 'Student Email',
            'father_name'  => 'Father Name',
            'mother_name'  => 'Mother Name',
            'address'      => 'Address',
            'dob'          => 'DOB',
            'class'        => 'Class',
            'section'      => 'Section',
            'session'      => 'Session',
            'adm_no'       => 'Admission no',
            'bus'          => 'Bus no',
            'blood_group'  => 'Blood Group',
            'roll_no'      => 'Roll no',
            'designation'  => 'Designation',
            'husband_name' => 'Husband Name',
            'emp_id'       => 'Emp ID',
            'emp_name'     => 'Employee Name',
            'blank_1'      => 'Blank 1',
            'blank_2'      => 'Blank 2',
            'created_at'   => 'Created At',
        ];

        // Prepare CSV output
        $filename = "assets/files/csv/example.csv";
        $myFile   = fopen($filename, 'w');

        // Header row
        $headerRow = [];
        foreach ($allowedFields as $field) {
            $headerRow[] = $fieldLabels[$field] ?? ucfirst(str_replace('_', ' ', $field));
        }
        fputcsv($myFile, $headerRow);

        // Data rows
        foreach ($data as $employe) {
            $row = [];
            foreach ($allowedFields as $field) {
                $val = $employe->$field ?? '';
                if (in_array($field, ['studen_signature', 'employe_signature']) && $val) {
                    $val = basename($val);
                }
                $row[] = $val;
            }
            fputcsv($myFile, $row);
        }

        fclose($myFile);

        $headers = [
            'Content-Type' => 'application/csv',
        ];
        $name = $pageTitle . time() . '.csv';
        return [$filename, $name, $headers];

    }

    public function studentExcel(Request $request)
    {
        $pageTitle = $this->pageTitle;
        $students = Student::query();
        $students->where('deleted', 0);
        $filter = $request->filter ?? [];

        $school_ids = $filter['school_id'] ?? [];
        if (!empty($school_ids)) {
            $students->whereIn('school_id', $school_ids);
        }

        $class_list = $filter['class'] ?? [];
        if (!empty($class_list)) {
            $students->whereIn('class', $class_list);
        }

        $students = $students->get();

        return $this->downloadExcelFile($pageTitle, $students);
    }

    protected function downloadExcelFile($pageTitle, $data)
    {
        $adminId     = auth()->guard('admin')->id();
        $get_student = Admin::find($adminId);
        $schoolsById = Admin::whereIn('id', $data->pluck('school_id')->unique())
            ->get(['id', 'code', 'name'])
            ->keyBy('id');

        $allowedFields = array_filter(explode(',', $get_student->fields ?? ''));

        // Force add all image fields for easy cross-referencing
        $imageFields = ['profile', 'father_image', 'mother_image', 'guardian_image', 'studen_signature', 'employe_signature'];
        foreach ($imageFields as $imgF) {
            if (!in_array($imgF, $allowedFields)) {
                $allowedFields[] = $imgF;
            }
        }

        $fieldLabels = [
            'student_name' => 'Student Name',
            'profile'      => 'Student Profile',
            'mobile'       => 'Phone Number',
            'email_id'     => 'Student Email',
            'father_name'  => 'Father Name',
            'mother_name'  => 'Mother Name',
            'address'      => 'Address',
            'dob'          => 'DOB',
            'class'        => 'Class',
            'section'      => 'Section',
            'session'      => 'Session',
            'adm_no'       => 'Admission no',
            'bus'          => 'Bus no',
            'blood_group'  => 'Blood Group',
            'roll_no'      => 'Roll no',
            'designation'  => 'Designation',
            'husband_name' => 'Husband Name',
            'emp_id'       => 'Emp ID',
            'emp_name'     => 'Employee Name',
            'blank_1'      => 'Blank 1',
            'blank_2'      => 'Blank 2',
            'created_at'   => 'Created At',
        ];

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Keep school identity together in the export: school name follows school code.
        $headerRow = ['School Code', 'School Name'];
        foreach ($allowedFields as $field) {
            $headerRow[] = $fieldLabels[$field] ?? ucfirst(str_replace('_', ' ', $field));
        }

        $sheet->fromArray($headerRow, NULL, 'A1');

        $rowData = [];
        foreach ($data as $employe) {
            $school = $schoolsById->get($employe->school_id);
            $row = [$school->code ?? '', $school->name ?? ''];
            foreach ($allowedFields as $field) {
                $val = $employe->$field ?? '';
                if (in_array($field, ['studen_signature', 'employe_signature']) && $val) {
                    $val = basename($val);
                }
                $row[] = $val;
            }
            $rowData[] = $row;
        }

        $sheet->fromArray($rowData, NULL, 'A2');

        $fileName = $pageTitle . time() . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        
        $tempFile = tempnam(sys_get_temp_dir(), 'excel');
        $writer->save($tempFile);

        return response()->download($tempFile, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }


public function ImgUpdate(Request $request)
{
    // Validation (optional to uncomment)
    // $request->validate([
    //     'id' => 'required|integer',
    //     'image' => 'required|file|image|mimes:jpeg,png,jpg,gif,webp',
    //     'type' => 'required|string|in:profile,father_image,mother_image,guardian_image'
    // ]);

    $student = Student::findOrFail($request->id);
    $admin = Admin::find(auth()->guard('admin')->id());
    $schoolCode = $student->school ? $student->school->code : $admin->code;

    $file = $request->file('image');

    $typeShort = $request->type;
    if ($typeShort === 'studen_signature') $typeShort = 'std';
    if ($typeShort === 'employe_signature') $typeShort = 'emp';

    // Unique JPG filename
    $filename = $schoolCode . '_' . time() . '_' . $typeShort . '.jpg';

    $destinationPath = public_path('students');

    // Create directory if it doesn't exist
    if (!File::exists($destinationPath)) {
        File::makeDirectory($destinationPath, 0755, true);
    }

    // Convert and save image as JPG using Intervention
    $image = Image::make($file)->encode('jpg', 90); // 90 is quality
    $image->save($destinationPath . '/' . $filename);

    // Update student record
    $student->{$request->type} = $filename;
    $student->save();

    return response()->json([
        'success' => true,
        'image_path' => asset('students/' . $filename)
    ]);
}



    public function store(Request $request, $id = 0)
    {

        //   DD($request->all());
        // Get current admin
        $adminId = auth()->guard('admin')->id();

        // Get allowed fields (only those will be saved)
        $admin         = Admin::find($adminId);
        abort_unless($admin, 403);
        $allowedFields = array_filter(explode(',', $admin->fields ?? ''));

        // All possible fields
        $allFields = [
            'student_name', 'profile', 'email_id', 'mobile', 'address', 'father_name', 'father_image',
            'mother_name', 'mother_image', 'guardian_image', 'dob', 'class', 'section', 'session', 'adm_no',
            'studen_signature', 'employe_signature', 'medium', 'bus', 'blood_group', 'roll_no',
            'designation', 'husband_name', 'emp_id', 'emp_name', 'blank_1', 'blank_2',
        ];

        // Validate only required fields
        $rules = [];
        foreach ($allFields as $field) {
            if (in_array($field, $allowedFields)) {
                if (in_array($field, ['profile', 'father_image', 'mother_image', 'guardian_image'])) {
                    $rules[$field] = 'nullable|image|mimes:jpeg,png,jpg';
                } elseif (in_array($field, ['email_id'])) {
                    $rules[$field] = 'nullable|email';
                } elseif (in_array($field, ['dob'])) {
                    $rules[$field] = 'nullable|date';
                } elseif (in_array($field, ['studen_signature', 'employe_signature'])) {
                    $rules[$field] = 'nullable|string';
                } else {
                    $rules[$field] = 'required|string';
                }
            }
        }

        if (!$id) {
            $rules['school_id'] = ['required', 'integer', function ($attribute, $value, $fail) use ($adminId) {
                if ($adminId != 1 && (int) $value !== (int) $adminId) {
                    $fail('You can only add students to your own school.');
                }
                if (!Admin::whereKey($value)->exists()) {
                    $fail('The selected school does not exist.');
                }
            }];

            // Browsers resend the same token when the user double-clicks or retries a POST.
            $rules['_submission_token'] = ['required', 'string', 'size:64'];
        }

        $validated = $request->validate($rules);

        if (!$id) {
            $token = $validated['_submission_token'];
            $cacheKey = 'student-create:' . $adminId . ':' . $token;
            if (\Illuminate\Support\Facades\Cache::add($cacheKey, true, now()->addMinutes(10)) === false) {
                return redirect()->route('admin.student.index')
                    ->with('info', 'This student form was already submitted. Duplicate record was not added.');
            }
        }

        // Insert or update
        $student = $id ? Student::findOrFail($id) : new Student();
        if($id){
            $schoolId = $student->school_id;
        }else{
              $schoolId = $validated['school_id'];
        }

         $student->school_id = $schoolId;
         $schoolCode = Admin::find($schoolId)->code ?? $admin->code;

        // Handle file/image upload
       foreach (['profile','father_image', 'mother_image', 'guardian_image'] as $imgField) {
                if ($request->hasFile($imgField)) {
                    $file = $request->file($imgField);
                    
                    $destinationPath = public_path('students');
                    if (!File::exists($destinationPath)) {
                        File::makeDirectory($destinationPath, 0755, true);
                    }
            
                    $filename = $schoolCode . '_' . time() . '_' . $imgField . '.jpg';
                    $image = Image::make($file)->encode('jpg', 90);
                    $image->save($destinationPath . '/' . $filename);
            
                    $student->$imgField = $filename;
                }
            }

        if ($request->has('cropped_profile')) {
            $croppedImage = $request->input('cropped_profile');
        
            if (preg_match('/^data:image\/(\w+);base64,/', $croppedImage)) {
                $croppedImage = substr($croppedImage, strpos($croppedImage, ',') + 1);
                $decoded = base64_decode($croppedImage);
        
                if ($decoded === false) {
                    throw new \Exception('Base64 decode failed');
                }
        
                $filename = $schoolCode . '_' . time() . '_profile.jpg';
                $destinationPath = public_path('students');
        
                if (!File::exists($destinationPath)) {
                    File::makeDirectory($destinationPath, 0755, true);
                }
        
                // Convert decoded base64 data to image and save as JPG
                $image = Image::make($decoded)->encode('jpg', 90);
                $image->save($destinationPath . '/' . $filename);
        
                $student->profile = $filename;
            }
        }

        // Handle signatures (base64 images)
      foreach (['studen_signature', 'employe_signature'] as $sigField) {
            $signature = $request->$sigField;
        
            if ($signature && preg_match('/^data:image\/(\w+);base64,/', $signature)) {
                $signature = str_replace(' ', '+', $signature);
                $signature = substr($signature, strpos($signature, ',') + 1);
        
                $decoded = base64_decode($signature);
        
                if ($decoded === false || strlen($decoded) < 100) {
                    throw new \Exception("Base64 decode failed or content too small");
                }
        
                $sigShort = ($sigField === 'studen_signature') ? 'std' : 'emp';
                $fileName = $schoolCode . '_' . time() . '_' . $sigShort . '.png';
                $destinationPath = public_path('students/signatures');
        
                if (!File::exists($destinationPath)) {
                    File::makeDirectory($destinationPath, 0755, true);
                }
        
                // Convert and save as PNG to preserve transparency
                $image = Image::make($decoded)->encode('png');
                $image->save($destinationPath . '/' . $fileName);
        
                $student->$sigField = '/signatures/' . $fileName;
            }
        }



        // Store other data fields
        foreach ($allFields as $field) {
            if (! in_array($field, ['profile', 'father_image', 'mother_image', 'guardian_image', 'studen_signature', 'employe_signature'])) {
                $student->$field = $request->$field;
            }
        }

        if (!$student->save()) {
            if (!$id && isset($cacheKey)) {
                \Illuminate\Support\Facades\Cache::forget($cacheKey);
            }
            return back()->withInput()->with('error', 'Student could not be saved. Please try again.');
        }

        return redirect()->route('admin.student.index', ['updated_id' => $student->id])
            ->with('success', 'Student saved successfully!')
            ->with('updated_id', $student->id);
    }

    protected function saveEmploye($request, $employe, $id)
    {
        $employe->name         = $request->name;
        $employe->email        = strtolower(trim($request->email));
        $employe->mobile       = $request->mobile;
        $employe->company_name = $request->company_name;
        $employe->address      = $request->address;
        $employe->save();
        Action::newEntry($employe, $id ? 'UPDATED' : 'CREATED');
    }

    protected function validation($request, $id = 0)
    {
        $request->validate([
            'name'         => 'required|string|max:40',
            'email'        => 'required|string|email|unique:employes,email,' . $id,
            'mobile'       => 'required|regex:/^([0-9]*)$/|unique:employes,mobile,' . $id,
            'company_name' => 'nullable|string|max:40',
            'address'      => 'nullable|string|max:500',
        ]);
    }

   public function import(Request $request)
{
    $fieldValues = $request->input('field_value', []);
    $fieldNames  = $request->input('field_name', []);
    $excelFile   = $request->file('upload_file');

    if (! $excelFile || ! $excelFile->isValid()) {
        return back()->with('error', 'Invalid Excel file.');
    }

    $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($excelFile->getRealPath());
    $sheetData   = $spreadsheet->getActiveSheet()->toArray();

    $headerRow = array_shift($sheetData); // Remove headers

    $columnIndexMap = [];
    foreach ($fieldValues as $i => $colLetter) {
        if (!empty($colLetter) && !empty($fieldNames[$i])) {
            $index = ord(strtoupper($colLetter)) - 65;
            $columnIndexMap[$fieldNames[$i]] = $index;
        }
    }

    $schoolId = (int) $request->input('school_id');
    $adminId = auth()->guard('admin')->id();
    abort_unless($schoolId && ($adminId == 1 || $schoolId === (int) $adminId), 403);

    $existingMobiles = Student::where('school_id', $schoolId)->where('deleted', 0)->pluck('mobile')->filter()->map(fn ($value) => trim((string) $value))->all();
    $existingEmails  = Student::where('school_id', $schoolId)->where('deleted', 0)->pluck('email_id')->filter()->map(fn ($value) => strtolower(trim((string) $value)))->all();
    $seenMobiles = [];
    $seenEmails = [];

    $importedData = [];

    foreach ($sheetData as $row) {
        $data = ['school_id' => $schoolId];
        foreach ($columnIndexMap as $fieldName => $index) {
            $data[$fieldName] = $row[$index] ?? null;
        }

        $mobile = trim((string) ($data['mobile'] ?? ''));
        $email = strtolower(trim((string) ($data['email_id'] ?? '')));
        if (($mobile !== '' && (in_array($mobile, $existingMobiles, true) || isset($seenMobiles[$mobile])))
            || ($email !== '' && (in_array($email, $existingEmails, true) || isset($seenEmails[$email])))) {
            continue;
        }

        Student::create($data);
        if ($mobile !== '') $seenMobiles[$mobile] = true;
        if ($email !== '') $seenEmails[$email] = true;
        $importedData[] = $data;
    }

    if (!empty($importedData)) {
        return redirect()->route('admin.student.index')->with('success', 'Excel data imported successfully!');
    } else {
        return redirect()->route('admin.student.index')->with('error', 'No valid data to import.');
    }
}

    public function delete($id){
        $delete = Student::find($id);
       if ($delete) {
            $delete->deleted = 1;
            $delete->save();
        }
       return redirect()->route('admin.student.index')->with('success', 'Student deleted successfully!');
    }
    public function downloadImages(Request $request)
    {
        if (auth()->guard('admin')->user()->role_id == 2 || auth()->guard('admin')->id() != 1) {
            abort(403, 'Unauthorized action.');
        }
        $schoolIds = $request->input('school_id');
        $classes = $request->input('class');
        $statuses = $request->input('status');
        $imageTypes = $request->input('image_types'); // array of types e.g. ['profile', 'father_image']

        if (empty($imageTypes)) {
            return back()->with('error', 'Please select at least one image type to download.');
        }

        $query = Student::where('deleted', 0);

        if (!empty($schoolIds)) {
            $query->whereIn('school_id', $schoolIds);
        }
        if (!empty($classes)) {
            $query->whereIn('class', $classes);
        }
        if (!empty($statuses)) {
            $query->whereIn('status', $statuses);
        }

        $students = $query->with('school')->get();

        if ($students->isEmpty()) {
            return back()->with('error', 'No students found for the selected filters.');
        }

        $zip = new ZipArchive;
        $fileName = 'Student_Images_' . time() . '.zip';
        $zipPath = public_path('downloads/' . $fileName);

        if (!File::exists(public_path('downloads'))) {
            File::makeDirectory(public_path('downloads'), 0755, true);
        }

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
            $filesAdded = 0;
            
            foreach ($students as $student) {
                $schoolName = $student->school ? preg_replace('/[^A-Za-z0-9\-]/', '_', $student->school->name) : 'Unknown_School';
                $studentName = preg_replace('/[^A-Za-z0-9\-]/', '_', $student->student_name) . '_' . $student->id;

                foreach ($imageTypes as $type) {
                    $imageValue = $student->$type;
                    if ($imageValue) {
                        $filePath = '';
                        if (in_array($type, ['studen_signature', 'employe_signature'])) {
                            $filePath = public_path('students' . $imageValue);
                        } else {
                            $filePath = public_path('students/' . $imageValue);
                        }

                        if (File::exists($filePath)) {
                            $originalFileName = basename($filePath);
                            $zipEntryName = $schoolName . '/' . $originalFileName; // Put in school folder, but no student subfolders
                            $zip->addFile($filePath, $zipEntryName);
                            $filesAdded++;
                        }
                    }
                }
            }

            $zip->close();

            if ($filesAdded > 0) {
                return response()->download($zipPath)->deleteFileAfterSend(true);
            } else {
                if (File::exists($zipPath)) {
                    File::delete($zipPath);
                }
                return back()->with('error', 'No image files were found for the selected criteria.');
            }
        }

        return back()->with('error', 'Failed to create zip file.');
    }
}
