<?php
# souvik
#suvankar
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\ExaminationController;
use App\Http\Controllers\EvaluatorController;
use App\Http\Controllers\EvaluatorDashboardController;
use App\Http\Controllers\AnswersheetController;
use App\Http\Controllers\AdminDetailsController;
use App\Http\Controllers\GenerateOtpController;
use App\Http\Controllers\EvaluatorInstAllocationController;
use App\Http\Controllers\AdminScheduleController;
use App\Http\Controllers\MarksEntryController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\StudentMarksController;
use App\Http\Controllers\AdminDesignationController;
use App\Http\Controllers\AdminInstituteController;
use App\Http\Controllers\AdminSemesterController;
use App\Http\Controllers\AdminSubjectCategoryController;
use App\Http\Controllers\AdminDepartmentController;
use App\Http\Controllers\AdminSubjectController;
use App\Http\Controllers\AdminTeacherController;
use App\Http\Controllers\AdminStudentMarksController;
use App\Http\Controllers\AdminInstituteWiseSummaryController;
use App\Http\Controllers\AdminDistrictController;
use App\Http\Controllers\SmsBroadcastController;
use App\Http\Controllers\EmailBroadcastController;
use App\Http\Controllers\MarksCorrectionController;
use App\Http\Controllers\AdminTeacherInfoMarksCorrectionController;
use App\Http\Controllers\AdminSaveTeacherAssignMarksCorrectionController;
use App\Http\Controllers\AdminMarksCorrectionEvaluatorInstAllocationSummaryController;
use App\Http\Controllers\AdminMarksCorrectionStudentMarksInfoController;
use App\Http\Controllers\AdminSaveMarksCorrectionSubjectMarksController;
use App\Http\Controllers\AdminMarksCorrectionEvaluatorSubjectAllocationSummaryController;
use App\Http\Controllers\CDCSaveAnswerscriptIntakeController;
use App\Http\Controllers\CDCGetAnswerscriptIntakeController;
use App\Http\Controllers\CDCGetAnswerscriptInfoBySubjectController;
use App\Http\Controllers\AdminTeacherInfoByInstAndSubjectController;
use App\Http\Controllers\CECSaveAnswerscriptIntakeTeacherController;
use App\Http\Controllers\CECSaveTeacherAssignSubjectController;
use App\Http\Controllers\AdminTransferCECController;
use App\Http\Controllers\AdminGetExternalExaminerDetailsController;
use App\Http\Controllers\AdminGetExternalExaminerAnswerScriptDetailsController;
use App\Http\Controllers\AdminGetScheduleListController;
use App\Http\Controllers\AdminSaveScheduleDetailsController;
use App\Http\Controllers\AdminSaveCDCController;
use App\Http\Controllers\AdminSaveCDCInstMapController;
use App\Http\Controllers\AdminSaveCECInstMapController;
use App\Http\Controllers\AdminSaveCECController;



Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
Route::post('/reset-password', [AuthController::class, 'reset_password']);

Route::post('/authenticate', [AuthController::class, 'authenticate']);
Route::post('/validate-security-code', [AuthController::class, 'validateSecurityCode']);
Route::get('/check-status/{user_id}', [StudentController::class, 'checkRedirect']);
Route::post('/print-reg-certificate', [StudentController::class, 'printRegistrationCertificate']);
Route::get('/print-reg-certificate-single/{reg_num?}/{sess_yr?}', [StudentController::class, 'printRegistrationCertificateSingle']);
Route::match(['get', 'post'], '/print-result-certificate-single', [StudentController::class, 'printResultCertificateSingle']);
Route::post('/registration-report-download', [StudentController::class, 'regReportDownload']);
Route::get('/download-reg-report-zip', [StudentController::class, 'downloadRegReportZip']);
Route::get('/download-reg-zip', [StudentController::class, 'downloadRegZip']);
Route::prefix('student')->middleware('authenticate')->group(function () {
    Route::post('/student-info-update', [StudentController::class, 'studentInfoUpdate']);
    Route::get('/download-form/{from_num}', [StudentController::class, 'downloadForm'])->withoutMiddleware('authenticate');
    Route::get('/student-details/{from_num}', [StudentController::class, 'studentdetails']);

    Route::get('/session-list', [StudentController::class, 'sessionList']);
    Route::post('/institute-add', [MasterController::class, 'instituteAdd']);
    Route::get('/institute-list/{i_code?}', [StudentController::class, 'instituteList']);
    Route::post('/branch-add', [MasterController::class, 'branchAdd']);

    Route::post('/eligible-for-registration-list', [StudentController::class, 'studentRegEligibleList']);
    Route::post('/eligible-for-registration', [StudentController::class, 'studentRegEligible']);
    Route::post('/registration-list', [StudentController::class, 'registrationList']);
    Route::post('/generate-reg-numbers', [StudentController::class, 'generateRegNo']);
    Route::post('/cancel-reg-numbers', [StudentController::class, 'registrationCancel']);
    Route::post('/send-registration-cancellation-mail', [EmailBroadcastController::class, 'sendRegistrationCancellationMail'])->withoutMiddleware('authenticate');
    Route::post('/print-registration-list', [StudentController::class, 'printRegistrationList']);
    Route::post('/registration-report-list', [StudentController::class, 'regReportList']);

    Route::post('/get-data-for-syllabus', [StudentController::class, 'getDataforsyllabus']);
    Route::get('/syllabus-id-list', [StudentController::class, 'syllabus_idList']);
    Route::post('/syllabus-tag', [StudentController::class, 'syllabusTagSubmit']);
    Route::post('/subject-list', [StudentController::class, 'subjectList']);
    Route::post('/submit-elective-subject', [StudentController::class, 'submitElectivePaper']);
    Route::post('/check-student-eligible-in-exam', [ExaminationController::class, 'checkStudentEligibleInExam']);
    Route::post('/check-exam-eligibility', [ExaminationController::class, 'checkStudentEligibleInExam']);
});
Route::prefix('enrollment')->middleware('authenticate')->group(function () {
    Route::post('/check-schedule', [AdminScheduleController::class, 'checkEnrollmentSchedule']);
    Route::post('/re-admission-list', [EnrollmentController::class, 're_admission_list']);
    Route::post('/re-admission-submit', [EnrollmentController::class, 're_admission_submit']);
    Route::get('/ra-institute-list', [AdminInstituteController::class, 'getRaInstituteList']);
    Route::post('/ra-institute-list', [AdminInstituteController::class, 'getRaInstituteList']);
    Route::post('/ra-student-list', [EnrollmentController::class, 'getRaStudentList']);
    Route::post('/get-enroll-student-details', [EnrollmentController::class, 'getEnrollStudentDetails']);
    Route::post('/enroll-student-details', [EnrollmentController::class, 'getEnrollStudentDetails']);
    Route::post('/update-student-enrollment-status', [EnrollmentController::class, 'updateStudentEnrollmentStatusByAdmin']);
    Route::post('/update-student-enrollment-status-by-admin', [EnrollmentController::class, 'updateStudentEnrollmentStatusByAdmin']);
    Route::post('/list', [EnrollmentController::class, 'list']);

    Route::post('/get-enrollment-fees-data', [PaymentController::class, 'getEnrollmentPaymentdata']);
    Route::post('/enroll-payment', [PaymentController::class, 'payment'])->withoutMiddleware('authenticate');
    Route::post('/payment-success', [PaymentController::class, 'enrollmentPaymentSuccess']);
    Route::post('/payment-faill', [PaymentController::class, 'enrollmentPaymentFail']);

    // Institute Payment Routes
    Route::post('/institute-payment', [PaymentController::class, 'institutePayment'])->withoutMiddleware('authenticate');
    Route::post('/institute-payment-success', [PaymentController::class, 'institutePaymentSuccess'])->withoutMiddleware('authenticate');
    Route::post('/institute-payment-fail', [PaymentController::class, 'institutePaymentFail'])->withoutMiddleware('authenticate');
    Route::get('/institute-payment-receipt/{order_id}', [PaymentController::class, 'getInstitutePaymentReceiptData'])->withoutMiddleware('authenticate');

    Route::post('/enroll-payment-offline', [PaymentController::class, 'paymentOffline']);
    Route::get('/enrollment-receipt', [EnrollmentController::class, 'enrollmentReceipt'])->withoutMiddleware('authenticate');
    Route::post('/submit', [EnrollmentController::class, 'enrollmentsubmit']);
    Route::get('/enrollment-download', [EnrollmentController::class, 'enrollmentDownload'])->withoutMiddleware('authenticate');
    Route::post('/rollno-generate-list', [EnrollmentController::class, 'rollno_generate_list']);
    Route::post('/rollno-generate-submit', [EnrollmentController::class, 'rollno_generate_submit']);
    Route::post('/exam-center-list', [EnrollmentController::class, 'exam_center_list']);
    Route::post('/exam-center-submit', [EnrollmentController::class, 'exam_center_submit']);
    Route::post('/generate-order-id', [PaymentController::class, 'generateEnrollmentStudentOrderId']);
    Route::post('/generate-student-order-id', [PaymentController::class, 'generateEnrollmentStudentOrderId']);
    Route::post('/report', [ReportController::class, 'getEnrollmentReport']);
    Route::post('/enrollment-report-count', [ReportController::class, 'getEnrollmentReport']);
});

Route::prefix('payment')->group(function () {
    Route::post('/save-pharmacy-payment-response', [PaymentController::class, 'savePharmacyPaymentResponse']);
    Route::post('/savePharmacyPaymentResponse', [PaymentController::class, 'savePharmacyPaymentResponse']);
    Route::get('/pending-payment-detail', [PaymentController::class, 'getPendingPaymentDetails']);
    // Backward-compatible aliases for existing clients.
    Route::get('/pending-payment-details', [PaymentController::class, 'getPendingPaymentDetails']);
    Route::get('/getPendingPaymentDetails', [PaymentController::class, 'getPendingPaymentDetails']);
});

Route::prefix('payment')->middleware('authenticate')->group(function () {
    Route::post('/student-payment-type', [PaymentController::class, 'getStudentPaymentTypeByStudentId']);
    Route::post('/student-payment-type-studentid', [PaymentController::class, 'getStudentPaymentTypeByStudentId']);
    Route::post('/student-payment-response', [PaymentController::class, 'getPaymentResponseByStudentId']);
    Route::post('/generateOrderId', [PaymentController::class, 'generateStudentOrderId']);
    Route::post('/generate-order-id', [PaymentController::class, 'generateStudentOrderId']);
    Route::post('/generateReviewOrderId', [PaymentController::class, 'generateStudentReviewOrderId']);
    Route::post('/generate-review-order-id', [PaymentController::class, 'generateStudentReviewOrderId']);
    Route::post('/generateRtiOrderId', [PaymentController::class, 'generateRtiStudentOrderId']);
    Route::post('/generate-rti-order-id', [PaymentController::class, 'generateRtiStudentOrderId']);
    Route::post('/generate-enrollment-order-id', [PaymentController::class, 'generateEnrollmentStudentOrderId']);
    Route::post('/generateEnrollmentOrderId', [PaymentController::class, 'generateEnrollmentStudentOrderId']);
    Route::post('/enrollment-student-generate-order-id', [PaymentController::class, 'generateEnrollmentStudentOrderId']);
    Route::post('/saveSbiPaymentDetails', [PaymentController::class, 'saveSbiPaymentDetails']);
    Route::post('/save-sbi-payment-details', [PaymentController::class, 'saveSbiPaymentDetails']);
    Route::post('/savePaymentDetails', [PaymentController::class, 'savePaymentDetails']);
    Route::post('/save-payment-details', [PaymentController::class, 'savePaymentDetails']);
    Route::post('/updateSbiPaymentResponse', [PaymentController::class, 'updateSbiPaymentResponse']);
    Route::post('/update-sbi-payment-response', [PaymentController::class, 'updateSbiPaymentResponse']);
    Route::get('/getPaymentDetailsByTransNo', [PaymentController::class, 'getPaymentDetailsByTransNo']);
    Route::get('/get-payment-details-by-trans-no', [PaymentController::class, 'getPaymentDetailsByTransNo']);
    Route::get('/details-by-transaction/{transactionNo}', [PaymentController::class, 'getPaymentDetailsByTransNo']);
    Route::get('/sbiPayment', [PaymentController::class, 'getPaymentDetailsByTransNo']);
});

// Document Upload Routes (Authentication Required)
Route::prefix('document')->middleware('authenticate')->group(function () {
    Route::post('/upload', [App\Http\Controllers\DocumentUploadController::class, 'upload']);
    Route::post('/upload-general', [App\Http\Controllers\DocumentUploadController::class, 'uploadGeneral']);
    Route::post('/upload-multiple', [App\Http\Controllers\DocumentUploadController::class, 'uploadMultiple']);
    Route::delete('/delete', [App\Http\Controllers\DocumentUploadController::class, 'delete']);
    Route::get('/info', [App\Http\Controllers\DocumentUploadController::class, 'getInfo']);
});

Route::prefix('master')->middleware('authenticate')->group(function () {
    Route::get('/syllabus-subject-list/{part}', [AdminController::class, 'syllabusSubjectList']);
    Route::post('/state-list/{user_type?}', [AdminController::class, 'allStates']);
    Route::post('/district-list/{user_type?}', [AdminController::class, 'allDistricts']);
    Route::get('/subdivision-list/{dist_id?}/{user_type?}', [AdminController::class, 'allSubdivisions']);
    Route::post('/block-municipality-list/{user_type?}', [AdminController::class, 'allBlockMunicipality']);
    Route::get('/students-board-list', [AdminController::class, 'studentsBoardList']);
    Route::get('/council-board-list', [MasterController::class, 'councilBoardList'])->withoutMiddleware('authenticate');

    //Holiday Master
    Route::post('/import-holidayList', [MasterController::class, 'importHolidayList']);
    Route::post('/insert-update-holiday', [MasterController::class, 'updateHolidayList']);
    Route::post('/get-holiday-list', [MasterController::class, 'getHolidayList']);

    Route::get('/away-center-list', [MasterController::class, 'allAwayCenter']);
    Route::post('/get-exam-schedule', [MasterController::class, 'getExamSchedule']);
    Route::post('/save-exam-schedule', [MasterController::class, 'saveExamSchedule']);
    Route::post('/subject-list-all', [MasterController::class, 'subjectList']);
    Route::post('/subject-list-theory', [MasterController::class, 'subjectListTheory']);

    Route::get('/schedule-list', [MasterController::class, 'scheduleList']);
    Route::post('/schedule-create', [MasterController::class, 'scheduleCreate']);
    Route::put('/schedule-update', [MasterController::class, 'scheduleUpdate']);
    Route::delete('/schedule-delete/{id}', [MasterController::class, 'scheduleDelete']);
    Route::post('/schedule-check', [MasterController::class, 'scheduleCheck']);

    Route::post('/cdc-submit', [MasterController::class, 'createCdc']);
    Route::get('/cdc-list', [MasterController::class, 'cdcList']);
    Route::post('/cdc-institute-tagging', [MasterController::class, 'cdcInstTagg']);
});

Route::prefix('attendance')->middleware('authenticate')->group(function () {
    Route::post('/room-allotment-list', [AttendanceController::class, 'roomAllotmentList']);
    Route::post('/room-allotment-submit', [AttendanceController::class, 'roomAllotmentSubmit']);
    Route::post('/college-wise-institute', [AttendanceController::class, 'collegeWiseInstitute']);
    Route::post('/institute-wise-center', [AttendanceController::class, 'instituteWiseCenter']);

    Route::post('/list-attendance', [AttendanceController::class, 'listAttendance']);
    Route::post('/update-attendance', [AttendanceController::class, 'updateAttendance']);
    Route::post('/final-submit-attendance', [AttendanceController::class, 'finalSubmitAttendance']);
    Route::post('/attendance-unlock', [AttendanceController::class, 'attendanceUnlock']);
    Route::post('/attendance-unlock-all', [AttendanceController::class, 'attendanceunlockAll']);

    Route::post('/center-list', [AttendanceController::class, 'listCentercode']);
});

Route::prefix('examinations')->middleware('authenticate')->group(function () {
    Route::get('/admit-card-download', [ExaminationController::class, 'downloadAdmitCard'])->withoutMiddleware('authenticate');
    Route::get('/admit-card-download-inbulk', [ExaminationController::class, 'downloadAdmitCardInbulk'])->withoutMiddleware('authenticate');
    Route::post('/admit-card-download-list', [ExaminationController::class, 'downloadAdmitCardList']);

    Route::post('/hall-sticker-institute-list', [ExaminationController::class, 'getHsInstituteList']);
    Route::post('/admin-hall-sticker-away-center', [ExaminationController::class, 'getAdminHsAwayList']);
    Route::post('/hall-sticker-list', [ExaminationController::class, 'hallStickerList']);
    Route::get('/hall-sticker-download', [ExaminationController::class, 'hallStickerDownload'])->withoutMiddleware('authenticate');

    //sachi 17112025
    Route::post('/descriptive-roll-institute-list', [ExaminationController::class, 'getHsInstituteList']);
    //sachi 17112025
    Route::post('/admin-descriptive-roll-away-center', [ExaminationController::class, 'getAdminHsAwayList']);
    Route::post('/descriptive-roll', [ExaminationController::class, 'descriptiveRoll']);
    Route::get('/descriptive-roll-download', [ExaminationController::class, 'descriptiveRollDownload'])->withoutMiddleware('authenticate');

    //sachi 17112025
    Route::post('/top-sheet-institute-list', [ExaminationController::class, 'getHsInstituteList']);
    //sachi 17112025
    Route::post('/admin-top-sheet-away-center', [ExaminationController::class, 'getAdminHsAwayList']);
    Route::post('/top-sheet-count', [ExaminationController::class, 'topSheetCount']);
    Route::get('/top-sheet-download', [ExaminationController::class, 'topSheetDownload'])->withoutMiddleware('authenticate');

    Route::get('/packing-slip', [ExaminationController::class, 'packingSlipDownload']);
    Route::get('/printing-instruction', [ExaminationController::class, 'printingInstruction']);
    Route::get('/decoding-list', [ExaminationController::class, 'decodingList']);

    Route::get('/center-wise-students/{part_sem}/{exam_year}/{center_code}', [ExaminationController::class, 'getCenterWiseStudents'])->withoutMiddleware('authenticate');
    Route::post('/check-student-eligible-in-exam', [ExaminationController::class, 'checkStudentEligibleInExam']);
    Route::post('/check-student-eligible', [ExaminationController::class, 'checkStudentEligibleInExam']);
    Route::post('/ra-details-by-registration-number', [ExaminationController::class, 'getRaDetailsListByStudentRegistrationNumber']);
    Route::post('/ra-details-list-by-student-registration-number', [ExaminationController::class, 'getRaDetailsListByStudentRegistrationNumber']);
    Route::post('/update-ra-studentmarks', [ExaminationController::class, 'updateRaStudentMarks']);
    Route::post('/update-ra-student-marks', [ExaminationController::class, 'updateRaStudentMarks']);
    Route::post('/all-examination-institutes', [ExaminationController::class, 'getAllExaminationInstitutes']);
    Route::post('/examination-institutes', [ExaminationController::class, 'getAllExaminationInstitutes']);
    Route::get('/examination-institutes', [ExaminationController::class, 'getAllExaminationInstitutes']);
    Route::post('/save-examination-center', [ExaminationController::class, 'saveExaminationCenter']);
    Route::post('/save-examinationcenter', [ExaminationController::class, 'saveExaminationCenter']);
    Route::post('/get-examination-center', [ExaminationController::class, 'getExaminationCenter']);
    Route::post('/get-examinationcenter', [ExaminationController::class, 'getExaminationCenter']);
    Route::post('/examination-centers', [ExaminationController::class, 'getExaminationCenter']);
    Route::post('/admin-get-examination-center', [ExaminationController::class, 'getExaminationCenter']);
    Route::post('/get-source-examination-center-by-instcode', [ExaminationController::class, 'getExaminationCenterByInstCode']);
    Route::post('/student-count-in-examination-center', [ExaminationController::class, 'getStudentCountInExaminationCenter']);
    Route::post('/save-routine', [ExaminationController::class, 'saveRoutine']);
    Route::post('/admin-save-routine', [ExaminationController::class, 'saveRoutine']);
    Route::post('/routine-list', [ExaminationController::class, 'getRoutineList']);
    Route::post('/get-routine-list', [ExaminationController::class, 'getRoutineList']);
    Route::post('/get-routinelist', [ExaminationController::class, 'getRoutineList']);
    Route::post('/routinelist', [ExaminationController::class, 'getRoutineList']);
    Route::post('/get-admit-card-details', [ExaminationController::class, 'getAdmitCardDetails']);
    Route::post('/admit-card-details', [ExaminationController::class, 'getAdmitCardDetails']);
    Route::post('/get-admitcard-details', [ExaminationController::class, 'getAdmitCardDetails']);
    Route::post('/admitcard-details', [ExaminationController::class, 'getAdmitCardDetails']);
    Route::post('/get-student-routine-info', [ExaminationController::class, 'getStudentRoutineInfo']);
    Route::post('/student-routine-info', [ExaminationController::class, 'getStudentRoutineInfo']);
    Route::post('/admin-get-student-routine-info', [ExaminationController::class, 'getStudentRoutineInfo']);
    Route::post('/student-routine', [ExaminationController::class, 'getStudentRoutineInfo']);
    Route::post('/get-student-routine', [ExaminationController::class, 'getStudentRoutineInfo']);
    Route::post('/get-admit-card-with-routine', [ExaminationController::class, 'getAdmitCardWithRoutine']);
    Route::post('/admit-card-with-routine', [ExaminationController::class, 'getAdmitCardWithRoutine']);
    Route::post('/get-admitcard-with-routine', [ExaminationController::class, 'getAdmitCardWithRoutine']);
    Route::post('/admin-get-student-admit-card-routine', [ExaminationController::class, 'getAdmitCardWithRoutine']);
    Route::post('/get-rti-subject-list-by-student-id', [ExaminationController::class, 'getRtiSubjectListByStudentId']);
    Route::post('/save-rti-subject', [ExaminationController::class, 'saveRtiSubject']);
    Route::post('/get-rti-subject-details-by-student-id', [ExaminationController::class, 'getRtiSubjectDetailsByStudentId']);
    Route::get('/get-admit-card-details', [ExaminationController::class, 'getAdmitCardDetails']);
    Route::get('/admit-card-details', [ExaminationController::class, 'getAdmitCardDetails']);
    Route::get('/get-admitcard-details', [ExaminationController::class, 'getAdmitCardDetails']);
    Route::get('/admitcard-details', [ExaminationController::class, 'getAdmitCardDetails']);
    Route::get('/get-admit-card-with-routine', [ExaminationController::class, 'getAdmitCardWithRoutine']);
    Route::post('/get-appearing-candidates-by-inst', [ExaminationController::class, 'getAppearingCandidatesByInst']);
    Route::post('/update-exam-attendance-status-by-inst', [ExaminationController::class, 'updateExamAttendanceStatusByInst']);
    Route::post('/get-topsheet-list-by-inst', [ExaminationController::class, 'getTopSheetListByInst']);
});

Route::prefix('answersheet')->middleware('authenticate')->group(function () {
    Route::get('/subject-list', [AnswersheetController::class, 'subjectList']);
    Route::post('/submit-mask-setup', [AnswersheetController::class, 'updateMaskSetup']);
    Route::post('/get-mask-list', [AnswersheetController::class, 'getMaskList']);
    Route::post('/institute-list', [AnswersheetController::class, 'getInstituteList']);
    Route::post('/list-for-serial', [AnswersheetController::class, 'listAnswersheetSerialEntry']);

    # Route::post('/final-submit-attendance', [AttendanceController::class, 'finalSubmitAttendance']);
    Route::post('/final-submit-masking', [AnswersheetController::class, 'finalSubmitMasking']);
});

Route::prefix('evaluator')->middleware('authenticate')->group(function () {
    Route::get('/marks-entry-dashboard', [EvaluatorDashboardController::class, 'dashboard'])->withoutMiddleware('authenticate');
    Route::get('/marks-entry-courses', [EvaluatorDashboardController::class, 'courseList'])->withoutMiddleware('authenticate');

    Route::get('/subject-list', [EvaluatorController::class, 'subjectList']);

    Route::get('/exam-year-list', [EvaluatorController::class, 'examYearList']);
    Route::post('/examiner-subject-list', [EvaluatorController::class, 'evaluatorSubjectList']);
    Route::post('/examiner-institute-list', [EvaluatorController::class, 'evaluatorInstituteList']);

    Route::get('/evaluator-list', [EvaluatorController::class, 'evaluatorList']);
    Route::get('/evaluator-detail', [EvaluatorController::class, 'evaluatorDetail']);
    Route::get('/evaluator-profile-info', [EvaluatorController::class, 'evaluatorProfileInfo'])->withoutMiddleware('authenticate');
    Route::post('/evaluator-submit', [EvaluatorController::class, 'evaluatorSubmit']);

    Route::post('/evaluator-allocation-submit', [EvaluatorController::class, 'allocationSubmit']);
    Route::get('evaluator-download-pdf', [EvaluatorController::class, 'downloadPdf'])->withoutMiddleware('authenticate');
    Route::post('evaluator-send-mail', [EvaluatorController::class, 'sendMail']);
    Route::post('/evaluator-allocation-list', [EvaluatorController::class, 'allocationList']);
    Route::get('/evaluator-allocation-detail', [EvaluatorController::class, 'allocationDetail']);
    Route::get('/allocation-subject-list', [EvaluatorController::class, 'alocationSubjectList']);
    Route::post('/evaluator-roll-list', [EvaluatorController::class, 'evaluatorRollList']);
    Route::get('/evaluator-allocation-inst-list', [EvaluatorController::class, 'evaluatorAllocationInstList']);
    Route::get('/evaluator-allocation-cdc-list', [EvaluatorController::class, 'evaluatorAllocationCDCList']);
});

Route::prefix('admin')->middleware('authenticate')->group(function () {
    Route::post('/pone-student-list', [AdminController::class, 'studentListPone']);
});

Route::prefix('marks-entry')->middleware('authenticate')->group(function () {
    Route::post('/institute-list', [MarksEntryController::class, 'instituteList']);
    Route::post('/marks-entry-subject-list', [MarksEntryController::class, 'marksEntrysubjectList']);
    Route::post('/list', [MarksEntryController::class, 'list']);
    Route::post('/submit', [MarksEntryController::class, 'submit']);
    Route::post('/unlock-all', [MarksEntryController::class, 'unlockAllMarks']);
    Route::post('/download-marks-sheet', [MarksEntryController::class, 'downloadMarksSheet']);

    //Route::get('written-marksfolio-pdf', [MarksEntryController::class, 'downloadWrittenFolio'])->withoutMiddleware('authenticate');
    Route::post('/written-marksfolio-pdf', [MarksEntryController::class, 'downloadWrittenFolio']);

    Route::post('/hoe-list', [MarksEntryController::class, 'hoeList']);
    Route::post('/hoe-submit', [MarksEntryController::class, 'hoeSubmit']);
});
//->middleware('authenticate')
Route::prefix('reports')->group(function () {
    Route::post('/registered-student-report-list', [ReportController::class, 'registeredStudentReportList']);
    Route::get('/student-details-by-institute-admin', [ReportController::class, 'studentDetailsListByInstituteAdmin'])->middleware('authenticate');
    Route::post('/student-details-by-institute-admin', [ReportController::class, 'studentDetailsListByInstituteAdmin'])->middleware('authenticate');
    Route::post('/update-student-phone-or-aadhaar-details-by-inst-admin', [ReportController::class, 'updateStudentPhoneOrAadhaarDetailsByInstAdmin'])->middleware('authenticate');;
    Route::get('/registered-student-details-by-institute-admin', [ReportController::class, 'registeredStudentDetailsListByInstituteAdmin']);
    Route::post('/registered-student-details-by-institute-admin', [ReportController::class, 'registeredStudentDetailsListByInstituteAdmin']);
    Route::get('/registered-student-details-by-student-id', [ReportController::class, 'registeredStudentDetailsListByStudentId']);
    Route::post('/registered-student-details-by-student-id', [ReportController::class, 'registeredStudentDetailsListByStudentId']);
    Route::post('/update-student-details-by-admin', [ReportController::class, 'updateStudentDetailsByAdmin']);
    Route::post('/update-student-details-by-admin-v1', [ReportController::class, 'updateStudentDetailsByAdminV1']);
    Route::post('/update-student-registration-status-by-admin', [ReportController::class, 'updateStudentRegistrationStatusByAdmin']);
    Route::post('/save-confirmation-status', [ReportController::class, 'saveConfirmationStatus']);
    Route::get('/result-department-wise-report-list', [ReportController::class, 'resultDepartmentWiseReportList']);
    Route::get('/result-subject-wise-report-list', [ReportController::class, 'resultSubjectWiseReportList']);
    Route::get('/student-result-report', [ReportController::class, 'studentResultReport']);
    Route::get('/result-status-count-inst', [ReportController::class, 'resultStatusCountInst']);
    Route::post('/result-status-count-inst', [ReportController::class, 'resultStatusCountInst']);
    Route::get('/result-status-details-inst', [ReportController::class, 'resultStatusDetailsInst']);
    Route::post('/result-status-details-inst', [ReportController::class, 'resultStatusDetailsInst']);
    Route::get('/student-marks-details', [ReportController::class, 'studentMarksDetails']);
    Route::post('/student-marks-details', [ReportController::class, 'studentMarksDetails']);
    Route::get('/review-details-by-registration-number', [ReportController::class, 'reviewDetailsListByStudentRegistrationNumber']);
    Route::post('/review-details-by-registration-number', [ReportController::class, 'reviewDetailsListByStudentRegistrationNumber']);
    Route::get('/student-review-details-by-council', [ReportController::class, 'studentReviewDetailsListByCouncil']);
    Route::post('/student-review-details-by-council', [ReportController::class, 'studentReviewDetailsListByCouncil']);
    Route::get('/student-registration-download', [ReportController::class, 'studentRegistrationDownload']);
    Route::post('/student-registration-download', [ReportController::class, 'studentRegistrationDownload']);
    Route::match(['get', 'post'], '/result-download-inst', [ReportController::class, 'resultCertificateDownloadInst']);
    Route::match(['get', 'post'], '/result-certificate-download-inst', [ReportController::class, 'resultCertificateDownloadInst']);
    Route::post('/review-result-download-inst', [ReportController::class, 'reviewResultCertificateDownloadInst']);
    Route::match(['get', 'post'], '/rti-result-download-inst', [ReportController::class, 'rtiResultCertificateDownloadInst']);
    Route::post('/get-enrollment-report-count', [ReportController::class, 'getEnrollmentReport']);
});
Route::match(['get', 'post'], '/result-download-inst', [ReportController::class, 'resultCertificateDownloadInst']);
Route::post('/review-result-download-inst', [ReportController::class, 'reviewResultCertificateDownloadInst']);
Route::match(['get', 'post'], '/rti-result-download-inst', [ReportController::class, 'rtiResultCertificateDownloadInst']);

Route::prefix('review')->middleware('authenticate')->group(function () {

    Route::get('/list', [ReviewController::class, 'getReviewList']);
    Route::post('/student-review-subjects', [ReviewController::class, 'getStudentReviewSubject']);
    Route::post('/teacher-list-of-review-subject', [ReviewController::class, 'getTeacherListOfReviewSubject']);
    Route::get('/teacher-list-of-review-subject', [ReviewController::class, 'getTeacherListOfReviewSubject']);
    Route::get('/teacher-info-by-institute', [ReviewController::class, 'getTeacherInfoByInstitute']);
    Route::post('/teacher-info-by-institute', [ReviewController::class, 'getTeacherInfoByInstitute']);
    Route::get('/student-details-by-teacher', [ReviewController::class, 'getReviewStudentDetailsByTeacherId']);
    Route::post('/student-details-by-teacher', [ReviewController::class, 'getReviewStudentDetailsByTeacherId']);
    Route::post('/save-pharmacy-review-subject', [ReviewController::class, 'savePharmacyReviewSubject']);
    Route::post('/savePharmacyReviewSubject', [ReviewController::class, 'savePharmacyReviewSubject']);
    Route::post('/student-review-apply', [ReviewController::class, 'applyForReview']);
    Route::post('/review-payment', [PaymentController::class, 'reviewPayment']);
    Route::get('/review-receipt', [ReviewController::class, 'reviewReceipt'])->withoutMiddleware('authenticate');
    Route::get('/review-list', [ReviewController::class, 'getReviewList']);

    Route::post('/institute-list', [ReviewController::class, 'marksEntryVerifyInstituteList']);
    Route::post('/subject-list', [ReviewController::class, 'marksEntryVerifySubjectList']);

    Route::post('/marks-entry/list', [ReviewController::class, 'marksEntryList']);

    Route::post('/marks-entry/submit', [ReviewController::class, 'marksEntrySubmit']);
    Route::post('/marks-verify/hoe-list', [ReviewController::class, 'MarksVerifyhoeList']);

});

/*
|--------------------------------------------------------------------------
| Admin Details Routes  —  fn_getadmindetailsbyusername
|--------------------------------------------------------------------------
*/
Route::prefix('admin-details')->group(function () {
    // Public lookup — password is stripped from the response
    Route::get('/by-username',  [AdminDetailsController::class, 'getByUsername']);
    Route::post('/by-username', [AdminDetailsController::class, 'getByUsername']);

    // Raw response including password hash — requires valid auth token
    Route::post('/raw', [AdminDetailsController::class, 'getRaw'])->middleware('authenticate');
});

/*
|--------------------------------------------------------------------------
| Student Details Routes  —  fn_getstudentdetailsbyusername
|--------------------------------------------------------------------------
*/
Route::prefix('student-details')->group(function () {
    Route::get('/by-username',  [StudentController::class, 'getByUsername']);
    Route::post('/by-username', [StudentController::class, 'getByUsername']);
});

/*
|--------------------------------------------------------------------------
| Generate OTP Routes  —  fn_generateotp
|--------------------------------------------------------------------------
| Type  8        → Email only
| Type  9,10,11  → SMS only
| Type  12       → SMS + Email
|--------------------------------------------------------------------------
*/
Route::prefix('generate-otp')->group(function () {
    Route::post('/send',             [GenerateOtpController::class, 'generate'])->withoutMiddleware('authenticate');
    Route::post('/update-otp-used',  [GenerateOtpController::class, 'updateOtpUsed'])->withoutMiddleware('authenticate');
    Route::post('/verify',           [GenerateOtpController::class, 'verifyOtp'])->withoutMiddleware('authenticate');
});

Route::prefix('evaluator')->middleware('authenticate')->group(function () {
    Route::post('/inst-allocation-summary', [EvaluatorInstAllocationController::class, 'getSummary']);
});

Route::prefix('admin/schedule')->middleware('authenticate')->group(function () {
    Route::post('/check', [AdminScheduleController::class, 'checkSchedule']);
    Route::post('/check-enrollment-schedule', [AdminScheduleController::class, 'checkEnrollmentSchedule']);
    Route::post('/save', [AdminSaveScheduleDetailsController::class, 'saveScheduleDetails']);
    Route::post('/save-details', [AdminSaveScheduleDetailsController::class, 'saveScheduleDetails']);
});

Route::prefix('marks')->middleware('authenticate')->group(function () {
    Route::post('/student-marks-info-v1', [StudentMarksController::class, 'getStudentMarksInfoV1']);
});

Route::prefix('admin')->middleware('authenticate')->group(function () {
     Route::post('/institutes', [AdminInstituteController::class, 'getAllInstitutes']);
    Route::post('/save-institute', [AdminInstituteController::class, 'saveInstitute']);
    Route::post('/save-instritute', [AdminInstituteController::class, 'saveInstitute']);
    Route::get('/institute-list', [AdminInstituteController::class, 'getInstituteList']);
    Route::post('/institute-list', [AdminInstituteController::class, 'getInstituteList']);
    Route::get('/ra-institute-list', [AdminInstituteController::class, 'getRaInstituteList']);
    Route::post('/ra-institute-list', [AdminInstituteController::class, 'getRaInstituteList']);
    Route::post('/ra-student-list', [EnrollmentController::class, 'getRaStudentList']);
    Route::post('/get-enroll-student-details', [EnrollmentController::class, 'getEnrollStudentDetails']);
    Route::post('/enroll-student-details', [EnrollmentController::class, 'getEnrollStudentDetails']);
    Route::post('/update-student-enrollment-status', [EnrollmentController::class, 'updateStudentEnrollmentStatusByAdmin']);
    Route::post('/update-student-enrollment-status-by-admin', [EnrollmentController::class, 'updateStudentEnrollmentStatusByAdmin']);
    Route::post('/ra-details-by-registration-number', [ExaminationController::class, 'getRaDetailsListByStudentRegistrationNumber']);
    Route::post('/update-ra-studentmarks', [ExaminationController::class, 'updateRaStudentMarks']);
    Route::post('/update-ra-student-marks', [ExaminationController::class, 'updateRaStudentMarks']);
    Route::post('/all-examination-institutes', [AdminInstituteController::class, 'getAllExaminationInstitutes']);
    Route::post('/examination-institutes', [AdminInstituteController::class, 'getAllExaminationInstitutes']);
    Route::get('/examination-institutes', [AdminInstituteController::class, 'getAllExaminationInstitutes']);
    Route::post('/admin-get-all-examination-institutes', [AdminInstituteController::class, 'getAllExaminationInstitutes']);
    Route::post('/save-examination-center', [ExaminationController::class, 'saveExaminationCenter']);
    Route::post('/save-examinationcenter', [ExaminationController::class, 'saveExaminationCenter']);
    Route::post('/get-examination-center', [ExaminationController::class, 'getExaminationCenter']);
    Route::post('/get-examinationcenter', [ExaminationController::class, 'getExaminationCenter']);
    Route::post('/examination-centers', [ExaminationController::class, 'getExaminationCenter']);
    Route::post('/admin-get-examination-center', [ExaminationController::class, 'getExaminationCenter']);
    Route::post('/get-examination-center-by-inst-code', [ExaminationController::class, 'getExaminationCenterByInstCode']);
    Route::post('/get-examination-center-by-instcode', [ExaminationController::class, 'getExaminationCenterByInstCode']);
    Route::post('/get-examinationcenter-by-instcode', [ExaminationController::class, 'getExaminationCenterByInstCode']);
    Route::post('/admin-get-examination-center-by-inst-code', [ExaminationController::class, 'getExaminationCenterByInstCode']);
    Route::post('/admin-get-examination-center-by-instcode', [ExaminationController::class, 'getExaminationCenterByInstCode']);
    Route::post('/student-count-in-examination-center', [ExaminationController::class, 'getStudentCountInExaminationCenter']);
    Route::post('/save-routine', [ExaminationController::class, 'saveRoutine']);
    Route::post('/admin-save-routine', [ExaminationController::class, 'saveRoutine']);
    Route::post('/routine-list', [ExaminationController::class, 'getRoutineList']);
    Route::post('/get-routine-list', [ExaminationController::class, 'getRoutineList']);
    Route::post('/get-routinelist', [ExaminationController::class, 'getRoutineList']);
    Route::post('/routinelist', [ExaminationController::class, 'getRoutineList']);
    Route::post('/get-admit-card-details', [ExaminationController::class, 'getAdmitCardDetails']);
    Route::post('/admit-card-details', [ExaminationController::class, 'getAdmitCardDetails']);
    Route::post('/get-admitcard-details', [ExaminationController::class, 'getAdmitCardDetails']);
    Route::post('/admitcard-details', [ExaminationController::class, 'getAdmitCardDetails']);
    Route::post('/get-student-routine-info', [ExaminationController::class, 'getStudentRoutineInfo']);
    Route::post('/student-routine-info', [ExaminationController::class, 'getStudentRoutineInfo']);
    Route::post('/admin-get-student-routine-info', [ExaminationController::class, 'getStudentRoutineInfo']);
    Route::post('/student-routine', [ExaminationController::class, 'getStudentRoutineInfo']);
    Route::post('/get-student-routine', [ExaminationController::class, 'getStudentRoutineInfo']);
    Route::post('/get-admit-card-with-routine', [ExaminationController::class, 'getAdmitCardWithRoutine']);
    Route::post('/admit-card-with-routine', [ExaminationController::class, 'getAdmitCardWithRoutine']);
    Route::post('/get-admitcard-with-routine', [ExaminationController::class, 'getAdmitCardWithRoutine']);
    Route::post('/admin-get-student-admit-card-routine', [ExaminationController::class, 'getAdmitCardWithRoutine']);
    Route::post('/get-rti-subject-list-by-student-id', [ExaminationController::class, 'getRtiSubjectListByStudentId']);
    Route::post('/save-rti-subject', [ExaminationController::class, 'saveRtiSubject']);
    Route::post('/get-rti-subject-details-by-student-id', [ExaminationController::class, 'getRtiSubjectDetailsByStudentId']);
    Route::post('/designations', [AdminDesignationController::class, 'getAllDesignations']);
    Route::post('/semesters', [AdminSemesterController::class, 'getAllSemesters']);
    Route::post('/subject-categories', [AdminSubjectCategoryController::class, 'getAllSubjectCategories']);
    Route::post('/departments', [AdminDepartmentController::class, 'getDepartmentsByInst']);
    Route::post('/subjects', [AdminSubjectController::class, 'getDeptAllSubjects']);
    Route::post('/subject-details', [AdminSubjectController::class, 'getSubjectDetails']);
    Route::post('/get-routine-subject-details', [AdminSubjectController::class, 'getRoutineSubjectDetails']);
    Route::post('/save-bank-info', [AdminController::class, 'saveBankInfo']);
    Route::post('/get-bank-info', [AdminController::class, 'getBankInfo']);
    Route::post('/get-bank-info-by-ifsc', [AdminController::class, 'getBankInfoByIfsc']);
    Route::post('/dashboard', [AdminController::class, 'getDashboard']);
    Route::post('/get-entered-student-marks-info', [AdminController::class, 'getEnteredStudentMarksInfo']);
    Route::post('/save-scrutinizer-user-info', [AdminController::class, 'saveUserInfo']);
    Route::post('/save-user-info', [AdminController::class, 'saveUserInfo']);
    Route::post('/addUser', [AdminController::class, 'addUser']);
    Route::post('/get-user-list', [AdminController::class, 'getUserList']);
    Route::post('/save-user-assign-subject-v2', [AdminController::class, 'saveUserAssignSubjectV2']);
    Route::post('/get-user-inst-allocation-summary', [AdminController::class, 'getUserInstAllocationSummary']);
    Route::post('/get-user-subject-allocation-summary', [AdminController::class, 'getUserSubjectAllocationSummary']);
    Route::post('/save-teacher', [AdminTeacherController::class, 'saveTeacherWithSubjects']);
    Route::post('/save-teacher-v2', [AdminTeacherController::class, 'saveTeacherWithSubjectsV2']);
    Route::post('/get-assigned-teachers', [AdminTeacherController::class, 'getAssignedTeacherInfo']);
    Route::post('/get-marks-entered-teachers-info', [AdminTeacherController::class, 'getMarksEnteredTeachersInfo']);
    Route::post('/delete-teacher', [AdminTeacherController::class, 'deleteTeacherInfo']);
    Route::post('/delete-teacher-subject', [AdminTeacherController::class, 'deleteTeacherSubjectInfo']);
    Route::post('/get-evaluator-subject-allocation-summary', [AdminTeacherController::class, 'getEvaluatorSubjectAllocationSummary']);
    Route::post('/get-review-evaluator-subject-allocation-summary', [AdminTeacherController::class, 'getReviewEvaluatorSubjectAllocationSummary']);
    Route::post('/get-review-evaluator-inst-allocation-summary', [AdminTeacherController::class, 'getReviewEvaluatorInstAllocationSummary']);
    Route::post('/get-review-student-marks-info', [StudentMarksController::class, 'getReviewStudentMarksInfo']);
    Route::post('/save-review-teacher-assign-subject', [AdminTeacherController::class, 'saveReviewTeacherAssignSubject']);
    Route::post('/save-review-subject-marks', [AdminStudentMarksController::class, 'saveReviewSubjectMarks']);
    Route::post('/save-student-marks', [AdminStudentMarksController::class, 'saveStudentMarks']);
    Route::post('/save-student-marks-v4', [AdminStudentMarksController::class, 'saveStudentMarks']);
    Route::post('/institute-wise-summary', [AdminInstituteWiseSummaryController::class, 'getInstituteWiseSummary']);
    Route::post('/examiner-wise-summary', [AdminInstituteWiseSummaryController::class, 'getExaminerWiseSummary']);
    Route::get('/district-list', [AdminDistrictController::class, 'getDistrictListByAdmin']);
    Route::post('/get-student-details-marks-correction', [MarksCorrectionController::class, 'getStudentDetailsMarksCorrection']);
    Route::post('/get-teacher-info-marks-correction', [AdminTeacherInfoMarksCorrectionController::class, 'getTeacherInfoMarksCorrection']);
    Route::post('/save-teacher-assign-marks-correction', [AdminSaveTeacherAssignMarksCorrectionController::class, 'saveTeacherAssignMarksCorrection']);
    Route::post('/get-marks-correction-evaluator-inst-allocation-summary', [AdminMarksCorrectionEvaluatorInstAllocationSummaryController::class, 'getMarksCorrectionEvaluatorInstAllocationSummary']);
    Route::post('/get-marks-correction-student-marks-info', [AdminMarksCorrectionStudentMarksInfoController::class, 'getMarksCorrectionStudentMarksInfo']);
    Route::post('/save-marks-correction-subject-marks', [AdminSaveMarksCorrectionSubjectMarksController::class, 'saveMarksCorrectionSubjectMarks']);
    Route::post('/get-marks-correction-evaluator-subject-allocation-summary', [AdminMarksCorrectionEvaluatorSubjectAllocationSummaryController::class, 'getMarksCorrectionEvaluatorSubjectAllocationSummary']);
    Route::post('/save-answerscript-intake', [CDCSaveAnswerscriptIntakeController::class, 'saveAnswerscriptIntake']);
    Route::post('/get-answerscript-intake', [CDCGetAnswerscriptIntakeController::class, 'getAnswerscriptIntake']);
    Route::post('/get-answerscript-info-by-subject', [CDCGetAnswerscriptInfoBySubjectController::class, 'getAnswerscriptInfoBySubject']);
    Route::post('/collect-answerscript', [CDCGetAnswerscriptInfoBySubjectController::class, 'collectAnswerscript']);
    Route::post('/collect-answerscripts', [CDCGetAnswerscriptInfoBySubjectController::class, 'collectAnswerscript']);
    Route::post('/get-teacher-info-by-inst-and-subject', [AdminTeacherInfoByInstAndSubjectController::class, 'getTeacherInfoByInstAndSubject']);
    Route::post('/save-cec-answerscript-intake-teacher', [CECSaveAnswerscriptIntakeTeacherController::class, 'saveAnswerscriptIntakeTeacher']);
    Route::post('/save-cec-teacher-assign-subject', [CECSaveTeacherAssignSubjectController::class, 'saveTeacherAssignSubject']);
    Route::post('/transfer-cec', [AdminTransferCECController::class, 'transferCEC']);
    Route::post('/get-external-examiner-details', [AdminGetExternalExaminerDetailsController::class, 'getExternalExaminerDetails']);
    Route::post('/get-external-examiner-answerscript-details', [AdminGetExternalExaminerAnswerScriptDetailsController::class, 'getExternalExaminerAnswerScriptDetails']);
    Route::post('/get-external-examiner-answer-script-details', [AdminGetExternalExaminerAnswerScriptDetailsController::class, 'getExternalExaminerAnswerScriptDetails']);
    Route::post('/get-schedule-list', [AdminGetScheduleListController::class, 'getScheduleList']);
    Route::post('/save-schedule-details', [AdminSaveScheduleDetailsController::class, 'saveScheduleDetails']);
    Route::post('/save-cdc', [AdminSaveCDCController::class, 'saveCDC']);
    Route::post('/save-cdc-inst-map', [AdminSaveCDCInstMapController::class, 'saveCDCInstMap']);
    Route::post('/get-cdc-details', [AdminSaveCDCInstMapController::class, 'getCDCDetails']);
    Route::post('/get-cec-details-by-cdc', [AdminSaveCDCInstMapController::class, 'getCECDetailsByCDC']);
    Route::post('/get-inst-map-details-by-cdc', [AdminSaveCDCInstMapController::class, 'getInstMapDetailsByCDC']);
    Route::post('/save-cec-inst-map', [AdminSaveCECInstMapController::class, 'saveCECInstMap']);
    Route::post('/get-inst-map-details-by-cec', [AdminSaveCECInstMapController::class, 'getInstMapDetailsByCEC']);
    Route::post('/save-cec', [AdminSaveCECController::class, 'saveCEC']);
});

Route::prefix('sms')->group(function () {
    Route::post('/broadcast', [SmsBroadcastController::class, 'sendBulkSms'])->withoutMiddleware('authenticate');
});

Route::prefix('mail')->group(function () {
    Route::post('/broadcast', [EmailBroadcastController::class, 'sendBulkEmail'])->withoutMiddleware('authenticate');
    Route::post('/send-registration-cancellation-mail', [EmailBroadcastController::class, 'sendRegistrationCancellationMail'])->withoutMiddleware('authenticate');
    Route::post('/send-student-enrollment-fee-mail', [EmailBroadcastController::class, 'sendStudentEnrollmentFeeMail'])->withoutMiddleware('authenticate');
    Route::post('/send-institute-fee-adjustment-mail', [EmailBroadcastController::class, 'sendInstituteFeeAdjustmentMail'])->withoutMiddleware('authenticate');
    Route::post('/send-cec-teacher-assignment-mail', [EmailBroadcastController::class, 'sendCECTeacherAssignmentMail'])->withoutMiddleware('authenticate');
});
