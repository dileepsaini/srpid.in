@extends('admin.layouts.app')
@section('panel')
<style>
.table-responsive {
    height: 500px;
    overflow-y: auto;
    overflow-x: auto;
}
/* Prevent table from stacking on mobile */
#schoolTable {
    display: table !important;
    width: 100% !important;
}
#schoolTable td, #schoolTable th {
    display: table-cell !important;
    text-align: left !important;
    white-space: nowrap !important;
    vertical-align: middle !important;
    padding: 10px 15px !important;
}
#schoolTable tr {
    display: table-row !important;
}
#schoolTable thead {
    display: table-header-group !important;
}
#schoolTable tbody {
    display: table-row-group !important;
}
#schoolTable td::before {
    display: none !important;
}

#schoolTable thead th {
    position: sticky;
    top: 0;
    z-index: 10;
    background-color: #4634ff !important;
    color: #ffffff !important;
    box-shadow: 0 1px 2px rgba(0,0,0,0.1);
}
.dataTables_filter {
    display: none;
}
</style>
<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive--md table-responsive">
                    <table class="table table--light style--two" id="schoolTable">
                        <thead>
                            <tr>
                                <th>@lang('S.N.')</th>
                                <th>@lang('School Username')</th>
                                <th>@lang('School Name')</th>
                                <th>@lang('School Email')</th>
                                <th>@lang('School Partner')</th>
                                <th>@lang('School Phone')</th>
                                <th>@lang('School Addresh')</th>
                                <th>@lang('School Code')</th>
                                <th>@lang('Allowed Fields')</th>
                                <th>@lang('Role')</th>
                                <th>@lang('Status')</th>
                                <th>@lang('Action')</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
            
        </div>
    </div>
</div>
<x-confirmation-modal />

<!-- Create Update Modal -->
<div class="fade modal modal-xl" id="cuModal">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"></h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <i class="las la-times"></i>
                </button>
            </div>

            <form action="{{ route('admin.school.save') }}" method="POST">
                @csrf
                <div class="modal-body">

                    <div class="form-group">
                        <label>@lang('School Name')</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="form-group">
                        <label>@lang('Partner')</label>
                        <input type="text" class="form-control" name="partner">
                    </div>

                    <div class="form-group">
                        <label>@lang('School Username')</label>
                        <input type="text" class="form-control" name="username" required>
                    </div>

                    <div class="form-group">
                        <label>@lang('School Email')</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                    <div class="form-group">
                        <label>@lang('School Mobile No')</label>
                        <input type="text" class="form-control" name="mobile" required>
                    </div>
                    <div class="form-group">
                        <label>@lang('School Address')</label>
                        <input type="text" class="form-control" name="addresh" required>
                    </div>
                    <div class="form-group">
                        <label>@lang('School Code')</label>
                        <input type="text" class="form-control" name="code" required>
                    </div>
                    <div class="form-group">
                        <label>@lang('Upload Photo')</label>
                        <input type="file" class="form-control" name="image" >
                    </div>
                       @php
                                use Illuminate\Support\Facades\Auth;

                                   $adminId       = auth()->guard('admin')->id();
                        @endphp
                       @if ($adminId == 1)
                              
                             <div class="form-group">
                        <label>Select Student Field </label><br>

                        <label  style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]" checked value="student_name"> Student Name</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]"  value="profile"> Student Image</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]"  value="father_name"> Father Name</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]" value="father_image"> Father Image</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]"  value="mother_name"> Mother Name</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]" value="mother_image"> Mother Image</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]" value="guardian_image"> Guardian Image</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]"  value="dob"> DOB</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]"  value="mobile"> Mobile</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]"  value="address"> Address</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]" checked value="class"> Class</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]" checked value="section"> Section</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]" checked value="session"> Session</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]" checked value="adm_no"> Admission no.</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]" checked value="studen_signature"> Student Signature</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]" checked value="employe_signature"> Employe Signature</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]" checked value="medium"> Medium(Hindi, English)</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]" checked value="bus"> Bus no.</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]" checked value="blood_group"> Blood Group</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]" checked value="roll_no"> Roll no</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]" value="email_id"> E mail</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]" value="designation"> Designation</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]" value="husband_name"> Husband Name</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]" value="emp_id"> Emp ID</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]" value="emp_name"> Employee Name</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]" value="blank_1"> Blank 1</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]" value="blank_2"> Blank 2</label><br>
                        <label style="font-size: 18px;"><input style="width: 23px; height: 20px; vertical-align: middle; margin-right: 8px;" type="checkbox" name="fields[]" checked value="created_at"> Created At</label><br>
                    </div>

                     @endif
                    <div class="form-group">
                     
                        <label>@lang('Role')</label>
                       <select name="role_id" class="form-control" required>
                            <option value="" disabled selected>@lang('Select One')</option>
                        
                            @if ($adminId == 1)
                                {{-- Admin: Show Super Admin + all roles --}}
                                <option value="0">@lang('Super Admin')</option>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->id }}">{{ $role->name }}</option>
                                @endforeach
                            @else
                                {{-- Non-admin: Show only assigned role --}}
                              
                               @foreach ($roles as $role)
                                    @if($role->id != 1)
                                    <option value="{{ $role->id }}" selected>{{ $role->name }}</option>
                                    @endif
                                @endforeach
                            @endif
                        </select>

                    </div>

                    <div class="form-group">
                        <label>@lang('Password')</label>
                        <div class="input-group">
                            <input class="form-control" name="password" type="text" required>
                            <button class="input-group-text generatePassword" type="button">@lang('Generate')</button>
                        </div>
                    </div>
                </div>
                {{-- @permit('admin.school.save') --}}
                <div class="modal-footer">
                    <button type="submit" class="btn btn--primary w-100 h-45">@lang('Submit')</button>
                </div>
                {{-- @endpermit --}}
            </form>
        </div>
    </div>
</div>
@endsection

@push('breadcrumb-plugins')
<div class="d-flex align-items-center mb-2 mb-sm-0">
    <div class="input-group">
        <input type="text" id="customSearchBox" class="form-control bg--white" placeholder="Search by name, username, email, phone...">
        <span class="input-group-text bg--primary text-white" id="searchBtn" style="cursor: pointer;"><i class="las la-search"></i></span>
    </div>
</div>
@if(auth()->guard('admin')->id() == 1)
<a href="{{ route('admin.school.excel') }}" class="btn btn-sm btn-outline--success">
    <i class="las la-file-excel"></i>@lang('Excel Export')
</a>
@permit('admin.school.index')
<button type="button" id="studentReportExportBtn" class="btn btn-sm btn-outline--success">
    <i class="las la-file-excel"></i>@lang('Student Report Export')
</button>
@endpermit
@endif
@permit('admin.school.add')
<!-- Modal Trigger Button -->
<button type="button" class="btn btn-sm btn-outline--primary cuModalBtn" data-modal_title="@lang('Add New School')">
    <i class="las la-plus"></i>@lang('Add New')
</button>
@endpermit
@endpush

@push('script')
<script>
    $(function () {
        $('#studentReportExportBtn').on('click', function () {
            const button = $(this);
            button.prop('disabled', true);
            $.get('{{ route('admin.school.studentCountReport') }}')
                .done(function (report) {
                    const tbody = $('#studentReportTable tbody').empty();
                    window.studentCountReportSchools = report.schools || [];
                    renderStudentCountReport();
                    $('#studentReportModal').modal('show');
                })
                .fail(function () {
                    alert('Student report load nahi ho payi. Please try again.');
                })
                .always(function () {
                    button.prop('disabled', false);
                });
        });

        function renderStudentCountReport() {
                    const filter = $('#studentReportFilter').val() || 'all';
                    const selectedSchool = $('#studentReportSchool').val() || '';
                    let schools = window.studentCountReportSchools || [];
                    if (selectedSchool) {
                        schools = schools.filter(function (school) { return String(school.id) === selectedSchool; });
                    }
                    if (filter === 'total') {
                        schools = schools.filter(function (school) { return Number(school.total_students) > 0; });
                    } else if (filter === 'completed') {
                        schools = schools.filter(function (school) { return Number(school.completed_photos) > 0; });
                    } else if (filter === 'incomplete') {
                        schools = schools.filter(function (school) { return Number(school.incomplete_photos) > 0; });
                    }

                    const tbody = $('#studentReportTable tbody').empty();
                    const totals = { students: 0, completed: 0, incomplete: 0 };
                    schools.forEach(function (school, index) {
                        const totalStudents = Number(school.total_students) || 0;
                        const completed = Number(school.completed_photos) || 0;
                        const incomplete = Number(school.incomplete_photos) || 0;
                        $('<tr>').append(
                            $('<td>').text(index + 1),
                            $('<td>').text(school.name || ''),
                            $('<td>').text(totalStudents),
                            $('<td>').text(completed),
                            $('<td>').text(incomplete)
                        ).appendTo(tbody);
                        totals.students += totalStudents;
                        totals.completed += completed;
                        totals.incomplete += incomplete;
                    });
                    $('#reportTotalStudents').text(totals.students);
                    $('#reportCompletedPhotos').text(totals.completed);
                    $('#reportIncompletePhotos').text(totals.incomplete);
        }

        $('#studentReportApplyFilter').on('click', renderStudentCountReport);
        $('#studentReportFilter, #studentReportSchool').on('change', renderStudentCountReport);

        $('#studentReportModal').on('show.bs.modal', function () {
            const schoolSelect = $('#studentReportSchool');
            if (schoolSelect.children().length === 1) {
                (window.studentCountReportSchools || []).forEach(function (school) {
                    $('<option>').val(school.id).text(school.name).appendTo(schoolSelect);
                });
            }
        });
    });
</script>
@endpush

@if(auth()->guard('admin')->id() == 1)
@permit('admin.school.index')
<div class="modal fade" id="studentReportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Student Photo Report</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 align-items-end mb-3">
                    <div class="col-md-4">
                        <label for="studentReportSchool" class="form-label">School</label>
                        <select id="studentReportSchool" class="form-control">
                            <option value="">All Schools</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="studentReportFilter" class="form-label">Filter</label>
                        <select id="studentReportFilter" class="form-control">
                            <option value="all">All Students</option>
                            <option value="total">Total Student</option>
                            <option value="completed">Complete</option>
                            <option value="incomplete">Uncomplete</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="button" id="studentReportApplyFilter" class="btn btn-primary">Filter</button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="studentReportTable">
                        <thead><tr><th>Sr. No.</th><th>School Name</th><th>Total Students</th><th>Completed Photos</th><th>Incomplete Photos</th></tr></thead>
                        <tbody></tbody>
                        <tfoot><tr class="fw-bold"><th colspan="2">TOTAL</th><th id="reportTotalStudents">0</th><th id="reportCompletedPhotos">0</th><th id="reportIncompletePhotos">0</th></tr></tfoot>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <a href="{{ route('admin.school.studentCountExcel') }}" class="btn btn-success"><i class="las la-file-excel"></i> Download Excel</a>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endpermit
@endif

@push('script-lib')
<script src="{{ asset('assets/admin/js/cu-modal.js') }}"></script>
@endpush

@push('script')
<script>
    (function($) {
        "use strict";

        var schoolTable = $('#schoolTable').DataTable({
            processing: true,
            serverSide: true,
            pageLength: 50,
            ajax: "{{ route('admin.school.index') }}",
            columns: [
                {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
                {data: 'username', name: 'username'},
                {data: 'school_name', name: 'name'},
                {data: 'email', name: 'email'},
                {data: 'partner', name: 'partner'},
                {data: 'mobile', name: 'mobile'},
                {data: 'addresh', name: 'addresh'},
                {data: 'code', name: 'code'},
                {data: 'fields_allowed', name: 'fields_allowed', orderable: false, searchable: false},
                {data: 'role_name', name: 'role_name', orderable: false, searchable: false},
                {data: 'status', name: 'status', orderable: false, searchable: false},
                {data: 'action', name: 'action', orderable: false, searchable: false},
            ]
        });

        $('#customSearchBox').on('keyup', function() {
            schoolTable.search($(this).val()).draw();
        });

        $('#customSearchBox').on('keydown', function(e) {
            if (e.keyCode == 13) {
                e.preventDefault();
                return false;
            }
        });

        $('#searchBtn').on('click', function() {
            schoolTable.search($('#customSearchBox').val()).draw();
        });

        $('.generatePassword').on('click', function() {
            $(this).siblings('[name=password]').val(generatePassword());
        });

        $(document).on('click', '.cuModalBtn', function() {
            let passwordField = $('#cuModal').find($('[name=password]'));
            let label = passwordField.parents('.form-group').find('label')
            if ($(this).data('resource')) {
                passwordField.removeAttr('required');
                label.removeClass('required')
            } else {
                passwordField.attr('required', 'required');
                label.addClass('required')
            }
        });

        function generatePassword(length = 12) {
            let charset = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+<>?/";
            let password = '';

            for (var i = 0, n = charset.length; i < length; ++i) {
                password += charset.charAt(Math.floor(Math.random() * n));
            }

            return password
        }
    })(jQuery);

</script>
@endpush
