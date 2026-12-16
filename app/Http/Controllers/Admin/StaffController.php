<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Role;
use Illuminate\Http\Request;
use App\Rules\FileTypeValidate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class StaffController extends Controller
{

    public function index(Request $request)
    {
        $pageTitle = 'All School';
        $adminId = auth()->guard('admin')->id();

        if ($request->ajax()) {
            if ($adminId == 1) {
                $query = Admin::with('role');
            } else {
                $query = Admin::with('role')->where('id', $adminId);
            }

            return datatables()->of($query)
                ->addIndexColumn()
                ->addColumn('school_name', function ($row) {
                    return __($row->name);
                })
                ->addColumn('fields_allowed', function ($row) {
                    return implode(', ', explode(',', $row->fields));
                })
                ->addColumn('role_name', function ($row) {
                    return $row->role ? $row->role->name : __('Super Admin');
                })
                ->addColumn('status', function ($row) {
                    return $row->statusBadge;
                })
                ->addColumn('action', function ($row) {
                    return view('admin.school.action', ['staff' => $row])->render();
                })
                ->rawColumns(['status', 'action'])
                ->make(true);
        }

        $roles = Role::all();
        return view('admin.school.index', compact('pageTitle', 'roles'));
    }

    public function status($id)
    {
        return Admin::changeStatus($id);
    }

    public function save(Request $request, $id = 0)
    {

        // DD($request->all());

        $this->validation($request, $id);
        if ($id) {
            $staff   = Admin::findOrFail($id);
            $message = "School updated successfully";
        } else {
            $staff   = new Admin();
            $message = "New School added successfully";
        }

         if ($request->hasFile('image')) {
            try {
                $old = $staff->image;
                $staff->image = fileUploader($request->image, getFilePath('adminProfile'), getFileSize('adminProfile'), $old);
            } catch (\Exception $exp) {
                $notify[] = ['error', 'Couldn\'t upload your image'];
                return back()->withNotify($notify);
            }
        }
        $staff->name     = $request->name;
        $staff->username = $request->username;
        $staff->email    = $request->email;
        $staff->mobile    = $request->mobile;
        $staff->partner    = $request->partner;
        $staff->addresh    = $request->addresh;
        $staff->code    = $request->code;
        $staff->fields = implode(',', $request->fields);

        if($request->role_id != 0){
             $staff->role_id  = $request->role_id;
        }
        $staff->password = $request->password ? Hash::make($request->password) : $staff->password;
        $staff->save();
        $notify[] = ['success', $message];
        return back()->withNotify($notify);
    }

    public function add(){
        ///
    }
    public function edit(){
        ///
    }
    private function validation($request, $id)
    {
        $request->validate([
            'username' => 'required|unique:admins,username,' . $id,
            'code' => 'required|unique:admins,code,' . $id,
            'name'     => 'required',
            'email'    => 'required|unique:admins,email,' . $id,
            'password' => !$id ? 'required|min:6' : 'nullable',
        ]);
    }

    public function login($id)
    {
        Auth::guard('admin')->loginUsingId($id);
        return to_route('admin.dashboard');
    }

    public function schoolExcel(Request $request)
    {
        // Only allow super admin
        if (auth()->guard('admin')->id() != 1) {
            abort(403);
        }

        $schools = Admin::with('role')->get();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $headerRow = [
            'ID', 'School Username', 'School Name', 'School Email', 
            'School Partner', 'School Phone', 'School Address', 
            'School Code', 'Allowed Fields', 'Role', 'Status'
        ];

        $sheet->fromArray($headerRow, NULL, 'A1');

        $rowData = [];
        foreach ($schools as $school) {
            $rowData[] = [
                $school->id,
                $school->username,
                $school->name,
                $school->email,
                $school->partner,
                $school->mobile,
                $school->addresh,
                $school->code,
                implode(', ', explode(',', $school->fields)),
                $school->role ? $school->role->name : 'Super Admin',
                $school->status == 1 ? 'Active' : 'Inactive'
            ];
        }

        $sheet->fromArray($rowData, NULL, 'A2');

        $fileName = 'Schools_' . time() . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        
        $tempFile = tempnam(sys_get_temp_dir(), 'excel');
        $writer->save($tempFile);

        return response()->download($tempFile, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function studentCountExcel()
    {
        abort_unless(auth()->guard('admin')->id() == 1 && permit('admin.school.index'), 403);

        $schools = Admin::query()
            ->where('admins.id', '!=', 1)
            ->leftJoin('tbl_student', function ($join) {
                $join->on('tbl_student.school_id', '=', 'admins.id')
                    ->where('tbl_student.deleted', '=', 0);
            })
            ->where('admins.status', 1)
            ->groupBy('admins.id', 'admins.name')
            ->orderBy('admins.name')
            ->get([
                'admins.id',
                'admins.name',
                DB::raw('COUNT(tbl_student.id) as total_students'),
                DB::raw("SUM(CASE WHEN tbl_student.profile IS NOT NULL AND tbl_student.profile <> '' THEN 1 ELSE 0 END) as completed_photos"),
                DB::raw("SUM(CASE WHEN tbl_student.id IS NOT NULL AND (tbl_student.profile IS NULL OR tbl_student.profile = '') THEN 1 ELSE 0 END) as incomplete_photos"),
            ]);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['Sr. No.', 'School Name', 'Total Students', 'Completed Photos', 'Incomplete Photos'], null, 'A1');

        $rows = [];
        $totals = ['students' => 0, 'completed' => 0, 'incomplete' => 0];
        foreach ($schools as $index => $school) {
            $total = (int) $school->total_students;
            $completed = (int) $school->completed_photos;
            $incomplete = (int) $school->incomplete_photos;
            $rows[] = [$index + 1, $school->name, $total, $completed, $incomplete];
            $totals['students'] += $total;
            $totals['completed'] += $completed;
            $totals['incomplete'] += $incomplete;
        }

        if ($rows) {
            $sheet->fromArray($rows, null, 'A2');
        }
        $footerRow = count($rows) + 2;
        $sheet->fromArray(['TOTAL', '', $totals['students'], $totals['completed'], $totals['incomplete']], null, 'A' . $footerRow);
        $sheet->getStyle('A' . $footerRow . ':E' . $footerRow)->getFont()->setBold(true);
        foreach (range('A', 'E') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $fileName = 'School_Student_Photo_Counts_' . now()->format('Ymd_His') . '.xlsx';
        $tempFile = tempnam(sys_get_temp_dir(), 'school-counts');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($tempFile);

        return response()->download($tempFile, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function studentCountReport()
    {
        abort_unless(auth()->guard('admin')->id() == 1 && permit('admin.school.index'), 403);

        $schools = Admin::query()
            ->where('admins.id', '!=', 1)
            ->leftJoin('tbl_student', function ($join) {
                $join->on('tbl_student.school_id', '=', 'admins.id')
                    ->where('tbl_student.deleted', '=', 0);
            })
            ->where('admins.status', 1)
            ->groupBy('admins.id', 'admins.name')
            ->orderBy('admins.name')
            ->get([
                'admins.id',
                'admins.name',
                DB::raw('COUNT(tbl_student.id) as total_students'),
                DB::raw("SUM(CASE WHEN tbl_student.profile IS NOT NULL AND tbl_student.profile <> '' THEN 1 ELSE 0 END) as completed_photos"),
                DB::raw("SUM(CASE WHEN tbl_student.id IS NOT NULL AND (tbl_student.profile IS NULL OR tbl_student.profile = '') THEN 1 ELSE 0 END) as incomplete_photos"),
            ]);

        return response()->json([
            'schools' => $schools,
            'totals' => [
                'students' => (int) $schools->sum('total_students'),
                'completed' => (int) $schools->sum('completed_photos'),
                'incomplete' => (int) $schools->sum('incomplete_photos'),
            ],
        ]);
    }
}
