<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;
use STS\ZipStream\Facades\Zip;
use Exception;
use App\Models\User;
use App\Models\Token;
use App\Models\Institute;
use App\Models\Subject;
use App\Models\Elective;
use Illuminate\Support\Str;
use App\Models\Registerstudent;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Mail;
use App\Mail\StudentMail;

use Illuminate\Support\Facades\Storage;

class StudentController extends Controller
{
    /**
     * Get student details by username/mobile and aadhar number using PostgreSQL function.
     *
     * Calls: public.fn_getstudentdetailsbyusername(p_username, p_aadharnumber)
     *
     * GET  /student-details/by-username?username=8016605066&aadharnumber=123456789012
     * POST /student-details/by-username  { "username": "8016605066", "aadharnumber": "123456789012" }
     */
    public function getByUsername(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username'     => 'required|string|max:100',
            'aadharnumber' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error'   => true,
                'message' => $validator->errors(),
            ], 422);
        }

        $username     = trim($request->input('username'));
        $aadharNumber = $request->filled('aadharnumber') ? trim($request->input('aadharnumber')) : null;

        try {
            $result = DB::select(
                'SELECT public.fn_getstudentdetailsbyusername(?::varchar, ?::varchar) AS data',
                [$username, $aadharNumber]
            );

            if (empty($result)) {
                return response()->json([
                    'error'   => true,
                    'message' => 'No data found for the given username.',
                ], 404);
            }

            $raw = $result[0]->data ?? null;

            if ($raw === null) {
                return response()->json([
                    'error'   => true,
                    'message' => 'No student record found.',
                ], 404);
            }

            $studentData = is_string($raw) ? json_decode($raw, true) : (array) $raw;

            if (json_last_error() !== JSON_ERROR_NONE || empty($studentData)) {
                return response()->json([
                    'error'   => true,
                    'message' => 'Failed to parse student data from database.',
                ], 500);
            }

            $studentData = $this->normalizeStudentUploadPaths($studentData);

            return response()->json([
                'error' => false,
                'data'  => $studentData,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    private function normalizeStudentUploadPaths(array $studentData): array
    {
        $fileFields = [
            'photo',
            'signature',
            'studentPhoto',
            'studentSignature',
            's_photo',
            's_sign',
            'citizenshipDocument',
            'casteDocument',
            'physicallyChallengedDocument',
            'aadharDocument',
            'kanyashreeDocument',
            'pwdDocument',
            'ei_citizenship_doc',
            'ei_cast_doc',
            'ei_pc_certificate_doc',
            'ei_aadhar_doc',
            'ei_kanyashree_doc',
            'ei_pwd_doc',
        ];

        foreach ($fileFields as $field) {
            if (!empty($studentData[$field]) && is_string($studentData[$field])) {
                $studentData[$field] = $this->storageUploadsPath($studentData[$field]);
            }
        }

        return $studentData;
    }

    private function storageUploadsPath(string $path): string
    {
        $pathOnly = parse_url($path, PHP_URL_PATH) ?: $path;
        $filename = basename($pathOnly);

        if ($filename === '' || $filename === '.' || $filename === '/') {
            return $path;
        }

        return "/storage/uploads/{$filename}";
    }

    //Student Data update
    public function studentInfoUpdate(Request $request)
    {

        if ($request->header('token')) {
            $now = date('Y-m-d H:i:s');
            $token_check = Token::where('t_token', '=', $request->header('token'))->where('t_expired_on', '>=', $now)->first();

            if ($token_check) {
                $user_id = $token_check->t_user_id;

                if ($request->user_role != "STUDENT") {
                    $user_data = User::select('u_id', 'u_ref', 'u_role_id')->where('u_id', $user_id)->first();

                    $role_url_access_id = DB::table('pharmacy_auth_roles_permissions')->where('rp_role_id', $user_data->u_role_id)->pluck('rp_url_id');
                } else {
                    $role_url_access_id = DB::table('pharmacy_auth_roles_permissions')->where('rp_role_id', 2)->pluck('rp_url_id');
                }


                if (sizeof($role_url_access_id) > 0) {
                    $urls = DB::table('pharmacy_auth_urls')->where('url_visible', 1)->whereIn('url_id', $role_url_access_id)->get()->toArray();
                    $url_data = array_column($urls, 'url_name');

                    if (in_array('student/student-info-update', $url_data)) {
                        $validator = Validator::make($request->all(), [
                            'form_no' => 'required|max:255',
                            //'i_code' => 'required|max:255',
                        ]);
                        if ($validator->fails()) {
                            return response()->json(['errors' => true, 'message' => $validator->errors()], 422);
                        }
                        try {
                            $student = Registerstudent::where('s_appl_form_num', $request->form_no)->where('is_active', 1)->first();
                            if (!$student) {
                                return response()->json([
                                    'error' => true,
                                    'message' => 'Student record not found!'
                                ], 404);
                            }
                            $phoneExists = Registerstudent::whereNotNull('s_phone')->where('s_phone', $request->s_phone)
                                ->whereNot('s_appl_form_num', $request->form_no)
                                ->where('is_active', 1)
                                ->count();

                            $emailExists = Registerstudent::whereNotNull('s_email')->where('s_email', $request->s_email)
                                ->whereNot('s_appl_form_num', $request->form_no)
                                ->where('is_active', 1)
                                ->count();
                            if ($phoneExists) {
                                return response()->json([
                                    'error' => true,
                                    'message' => "This phone number already exists"
                                ]);
                            }

                            if ($emailExists) {
                                return response()->json([
                                    'error' => true,
                                    'message' => "This email address already exists"
                                ]);
                            }
                            if ($request->user_role != "COUNCIL_ADMIN") {
                                $validated = Validator::make($request->all(), [
                                    'first_name' => ['required'],
                                    'middle_name' => ['nullable'],
                                    'last_name' => ['required'],
                                    'father_name' => ['required'],
                                    'mother_name' => ['required'],
                                    'dob' => ['required'],
                                    'email' => ['required'],
                                    's_phone' => ['required'],
                                    's_aadhar_no' => ['required'],
                                    'gender' => ['required'],
                                    'address' => ['required'],
                                    'ps' => ['required'],
                                    'po' => ['required'],
                                    'pin' => ['required'],
                                    'is_married' => ['required'],
                                    'is_kanyashree' => ['required'],
                                    'is_pwd' => ['required'],
                                    's_photo' => ['required'],
                                    's_sign' => ['required'],
                                    'ei_guardian_name' => ['required'],
                                    'ei_guardian_relation' => ['required'],
                                    'ei_citizenship' => ['required'],
                                    'ei_citizenship_doc' => [
                                        Rule::requiredIf(function () {
                                            return request('ei_citizenship') !== 'INDIAN';
                                        }),
                                    ],
                                    'ei_state' => ['required'],
                                    'ei_district' => ['required'],
                                    'ei_sub_division' => ['required'],
                                    'ei_municipalty_block' => ['required'],
                                    'ei_cast_doc' => [
                                        Rule::requiredIf(function () use ($student) {
                                            return $student->s_caste !== 'GENERAL';
                                        }),
                                    ],
                                    'ei_pc_certificate_doc' => [
                                        Rule::requiredIf(function () {
                                            return request('is_pwd') == true;
                                        }),
                                    ],
                                    'ei_aadhar_doc' => [
                                        'required',

                                    ],
                                    'ei_board_name' => ['required'],
                                    'ei_last_institute' => ['required'],
                                    'ei_passing_yr' => ['required'],
                                    'ei_aggregate_marks' => ['required'],
                                    'ei_marks_obtained' => ['required'],
                                    'ei_marks_percentage' => ['required'],
                                    'ei_physics_marks' => ['required'],
                                    'ei_chemistry_marks' => ['required'],
                                    'ei_bio_or_math_marks' => ['required'],


                                ], [
                                    'first_name.required' => 'First name is required',
                                    'last_name.required' => 'Last name is required',
                                    'father_name.required' => 'Father\'s name is required',
                                    'mother_name.required' => 'Mother\'s name is required',
                                    'dob.required' => 'Date of birth is required',
                                    'email.required' => 'Email is required',
                                    's_phone.required' => 'Student phone number is required',
                                    's_aadhar_no.required' => 'Aadhar number is required',
                                    'gender.required' => 'Gender is required',
                                    'address.required' => 'Address is required',
                                    'ps.required' => 'Police Station is required',
                                    'po.required' => 'Post Office is required',
                                    'pin.required' => 'PIN code is required',
                                    'is_married.required' => 'Marital status is required',
                                    'is_kanyashree.required' => 'Kanyashree status is required',
                                    'is_pwd.required' => 'Disability status is required',
                                    's_photo.required' => 'Photos is required',
                                    's_sign.required' => 'Sign is required',
                                    'ei_guardian_name.required' => 'Guardian name is required',
                                    'ei_guardian_relation.required' => 'Guardian relation is required',
                                    'ei_citizenship.required' => 'Citizenship is required',
                                    'ei_citizenship_doc.required' => 'Citizenship document is required for Non Indian citizens',

                                    'ei_state.required' => 'State is required',
                                    'ei_district.required' => 'District is required',
                                    'ei_sub_division.required' => 'Sub Division is required',
                                    'ei_municipalty_block.required' => 'Block or Municipalty is required',

                                    'ei_cast_doc.required' => 'Caste certificate is required for non-General category',
                                    'ei_pc_certificate_doc.required' => 'PWD certificate is required for PWD students',
                                    'ei_aadhar_doc.required' => 'Aadhar document is required',
                                    'ei_aadhar_doc.mimes' => 'Aadhar document must be a file of type: jpg, jpeg, png, pdf',
                                    'ei_cast_doc.mimes' => 'Caste certificate must be a file of type: jpg, jpeg, png, pdf',
                                    'ei_pc_certificate_doc.mimes' => 'PWD certificate must be a file of type: jpg, jpeg, png, pdf',
                                    'ei_citizenship_doc.mimes' => 'Citizenship document must be a file of type: jpg, jpeg, png, pdf',
                                    'ei_other_qualification.required' => 'Please specify your other qualification if applicable.',
                                    'ei_board_name.required' => 'Board Name is required',
                                    'ei_last_institute.required' => 'Last Institute Name is required',
                                    'ei_passing_yr.required' => 'Passing Year is required',
                                    'ei_aggregate_marks.required' => 'Aggregate Marks is required',
                                    'ei_marks_obtained.required' => 'Obtained Marks is required',
                                    'ei_marks_percentage.required' => 'Marks percentageis is required',
                                    'ei_physics_marks' => 'Physics Marks is required',
                                    'ei_chemistry_marks' => 'Chemistry Marks is required',
                                    'ei_bio_or_math_marks' => 'Marks of Biology or Mathamatics is required',

                                ]);

                                if ($validated->fails()) {
                                    return response()->json([
                                        'error' => true,
                                        'message' => $validated->errors()->first()
                                    ]);
                                }
                            }

                            Artisan::call('storage:link');
                            //$aadharNo = $student->s_aadhar_original;
                            $aadharbyInput = $request->s_aadhar_no;
                            $lastFourDigits = substr($aadharbyInput, -4);
                            $encryptAadhar = encryptHEXFormat($lastFourDigits);

                            $photoPath = null;
                            $signPath = null;
                            $ei_citizenship_doc = null;
                            $ei_pc_certificate_doc = null;
                            $ei_aadhar_doc = null;
                            $ei_cast_doc = null;
                            $time = time();
                            $sess_year = $student->s_appl_sess_year;
                            if ($request->hasFile('ei_citizenship_doc')) {
                                $image = $request->file('ei_citizenship_doc');
                                $imageName = $request->form_no . '_citizen' . $time . '.' . $image->getClientOriginalExtension();
                                $ei_citizenship_doc = 'uploads/student_doc/' . $sess_year . '/' . $imageName;
                                $image->storeAs('uploads/student_doc/' . $sess_year . '/', $imageName, 'public');
                            }
                            if ($request->hasFile('ei_cast_doc')) {
                                $image = $request->file('ei_cast_doc');
                                $imageName = $request->form_no . '_cast' . $time . '.' . $image->getClientOriginalExtension();
                                $ei_cast_doc = 'uploads/student_doc/' . $sess_year . '/' . $imageName;
                                $image->storeAs('uploads/student_doc/' . $sess_year . '/', $imageName, 'public');
                            }
                            if ($request->hasFile('ei_pc_certificate_doc')) {
                                $image = $request->file('ei_pc_certificate_doc');
                                $imageName = $request->form_no . '_pc' . $time . '.' . $image->getClientOriginalExtension();
                                $ei_pc_certificate_doc = 'uploads/student_doc/' . $sess_year . '/' . $imageName;
                                $image->storeAs('uploads/student_doc/' . $sess_year . '/', $imageName, 'public');
                            }
                            if ($request->hasFile('ei_aadhar_doc')) {
                                $image = $request->file('ei_aadhar_doc');
                                $imageName = $request->form_no . '_aadhar' . $time . '.' . $image->getClientOriginalExtension();
                                $ei_aadhar_doc = 'uploads/student_doc/' . $sess_year . '/' . $imageName;
                                $image->storeAs('uploads/student_doc/' . $sess_year . '/', $imageName, 'public');
                            }
                            if ($request->hasFile('s_photo')) {
                                $image = $request->file('s_photo');
                                $imageName = $request->form_no . '_image' . $time . '.' . $image->getClientOriginalExtension();
                                $photoPath = 'uploads/student_doc/' . $sess_year . '/' . $imageName;
                                $image->storeAs('uploads/student_doc/' . $sess_year . '/', $imageName, 'public');
                            } else {
                                $photoPath = $student->s_photo;
                            }
                            if ($request->hasFile('s_sign')) {
                                $signature = $request->file('s_sign');
                                $signatureName = $request->form_no . '_sign' . $time . '.' . $signature->getClientOriginalExtension();
                                $signPath = 'uploads/student_doc/' . $sess_year . '/' . $signatureName;
                                $signature->storeAs('uploads/student_doc/' . $sess_year . '/', $signatureName, 'public');
                            } else {
                                $signPath = $student->s_sign;
                            }


                            $student->update([
                                's_first_name' => $request->first_name,
                                's_middle_name' => $request->middle_name,
                                's_last_name' => $request->last_name,
                                's_candidate_name' => Str::replace('  ', ' ', "{$request->first_name} {$request->middle_name} {$request->last_name}"),
                                's_father_name' => $request->father_name,
                                's_mother_name' => $request->mother_name,
                                's_dob' => $request->dob,
                                's_email' => $request->email,
                                's_phone' => $request->s_phone,
                                's_aadhar_no' => $encryptAadhar,
                                's_aadhar_original' => $aadharbyInput,
                                's_gender' => $request->gender,
                                'address' => $request->address,
                                'ps' => $request->ps,
                                'po' => $request->po,
                                'pin' => $request->pin,
                                'is_married' => $request->is_married ? 1 : 0,
                                'is_kanyashree' => $request->is_kanyashree ? 1 : 0,
                                's_pwd' => $request->is_pwd ? 1 : 0,
                                'is_profile_updated' => 1,
                                's_photo' => $photoPath,
                                's_sign' => $signPath,
                            ]);

                            $dataForExtraInfo = [
                                'ei_appl_form_num' => $student->s_appl_form_num,
                                'ei_guardian_name' => $request->ei_guardian_name,
                                'ei_guardian_relation' => $request->ei_guardian_relation,
                                'ei_citizenship' => $request->ei_citizenship,
                                'ei_citizenship_doc' => $ei_citizenship_doc,
                                'ei_state' => $request->ei_state,
                                'ei_district' => $request->ei_district,
                                'ei_sub_division' => $request->ei_sub_division,
                                'ei_municipalty_block' => $request->ei_municipalty_block,
                                'ei_cast_doc' => $ei_cast_doc,
                                'ei_pc_certificate_doc' => $ei_pc_certificate_doc,
                                'ei_aadhar_doc' => $ei_aadhar_doc,
                                'ei_board_name' => $request->ei_board_name,
                                'ei_last_institute' => $request->ei_last_institute,
                                'ei_passing_yr' => $request->ei_passing_yr,
                                'ei_aggregate_marks' => $request->ei_aggregate_marks,
                                'ei_marks_obtained' => $request->ei_marks_obtained,
                                'ei_marks_percentage' => $request->ei_marks_percentage,
                                'ei_physics_marks' => $request->ei_physics_marks,
                                'ei_chemistry_marks' => $request->ei_chemistry_marks,
                                'ei_bio_or_math_marks' => $request->ei_bio_or_math_marks,
                                'ei_other_qualification' => $request->ei_other_qualification,
                                'ei_physics_full_marks' => $request->ei_physics_full_marks,
                                'ei_chemistry_full_marks' => $request->ei_chemistry_full_marks,
                                'ei_bio_or_math_full_marks' => $request->ei_bio_or_math_full_marks,
                            ];


                            DB::table('pharmacy_student_extraInfo')->updateOrInsert(
                                ['ei_appl_form_num' => $student->s_appl_form_num],
                                $dataForExtraInfo
                            );
                            //auditTrail($student->s_appl_form_num, "{$student->s_candidate_name} updated details");
                            studentActivite($student->s_appl_form_num, "{$student->s_appl_form_num} with {$student->s_candidate_name} updated the required details.");

                            $studentData = Registerstudent::where('s_appl_form_num', $request->form_no)->first();

                            $rank_data = [];
                            $userRank = $studentData;

                            $rankArr = [
                                's_gen_rank',
                                's_sc_rank',
                                's_st_rank',
                                's_obca_rank',
                                's_obcb_rank',
                                's_pwd_rank',
                                's_tfw_rank',
                                's_ews_rank',
                                's_llq_rank',
                                's_exsm_rank'
                            ];

                            foreach ($rankArr as $val) {
                                $userRankData = (int) $userRank[$val];
                                if (!is_null($userRankData) && ($userRankData != 0)) {
                                    array_push($rank_data, [
                                        'category' => casteValue(Str::upper(explode('_', $val)[1])),
                                        'rank' => $userRankData
                                    ]);
                                }
                            }



                            return response()->json([
                                'error' => false,
                                'message' => 'Updated Successfully',
                                'profile_update' => (bool) $studentData->is_profile_updated,

                                'user' => [
                                    's_id' => $studentData->s_id,
                                    's_uuid' => $studentData->s_uuid,
                                    's_appl_form_num' => $studentData->s_appl_form_num,
                                    's_first_name' => $studentData->s_first_name,
                                    's_middle_name' => $studentData->s_middle_name,
                                    's_last_name' => $studentData->s_last_name,
                                    's_full_name' => $studentData->s_candidate_name,
                                    's_father_name' => $studentData->s_father_name,
                                    's_mother_name' => $studentData->s_mother_name,
                                    's_dob' => $studentData->s_dob,
                                    's_aadhar_no' => $encryptAadhar,
                                    's_aadhar_original' => $aadharbyInput,
                                    's_phone' => $studentData->s_phone,
                                    's_email' => $studentData->s_email,
                                    's_gender' => $studentData->s_gender,
                                    's_religion' => $studentData->s_religion,
                                    's_caste' => $studentData->s_caste,
                                    's_tfw' => $studentData->s_tfw,
                                    's_pwd' => $studentData->s_pwd,
                                    's_llq' => $studentData->s_llq,
                                    's_exsm' => $studentData->s_exsm,
                                    's_inst_code' => $studentData->s_inst_code,
                                    's_photo' => URL::to("storage/{$studentData->s_photo}"),
                                    's_sign' => URL::to("storage/{$studentData->s_sign}"),
                                    's_home_district' => !is_null($studentData->s_home_district) ? $studentData->s_home_district : "",
                                    's_schooling_district' => !is_null($studentData->s_schooling_district) ? $studentData->s_schooling_district : "",
                                    's_state_id' => $studentData->s_state_id,
                                    'created_at' => $studentData->created_at,
                                    'updated_at' => $studentData->updated_at,
                                    'address' => $studentData->address,
                                    'ps' => $studentData->ps,
                                    'po' => $studentData->po,
                                    'pin' => $studentData->pin,
                                    'is_married' => (bool) $studentData->is_married,
                                    'is_kanyashree' => (bool) $studentData->is_kanyashree,
                                    'role_id' => 2,
                                    'ei_guardian_name' => $request->ei_guardian_name,
                                    'ei_guardian_relation' => $request->ei_guardian_relation,
                                    'ei_citizenship' => $request->ei_citizenship,
                                    'ei_citizenship_doc' => $ei_citizenship_doc,
                                    'ei_state' => $request->ei_state,
                                    'ei_district' => $request->ei_district,
                                    'ei_sub_division' => $request->ei_sub_division,
                                    'ei_municipalty_block' => $request->ei_municipalty_block,
                                    'ei_cast_doc' => $ei_cast_doc,
                                    'ei_pc_certificate_doc' => $ei_pc_certificate_doc,
                                    'ei_aadhar_doc' => $ei_aadhar_doc,
                                    'ei_board_name' => $request->ei_board_name,
                                    'ei_last_institute' => $request->ei_last_institute,
                                    'ei_passing_yr' => $request->ei_passing_yr,
                                    'ei_aggregate_marks' => $request->ei_aggregate_marks,
                                    'ei_marks_obtained' => $request->ei_marks_obtained,
                                    'ei_marks_percentage' => $request->ei_marks_percentage,
                                    'ei_physics_marks' => $request->ei_physics_marks,
                                    'ei_chemistry_marks' => $request->ei_chemistry_marks,
                                    'ei_bio_or_math_marks' => $request->ei_bio_or_math_marks,
                                    'ei_other_qualification' => $request->ei_other_qualification,
                                ],
                            ]);
                        } catch (Exception $e) {
                            return response()->json([
                                'error' => true,
                                'message' => $e->getMessage()
                            ]);
                        }
                    } else {
                        return response()->json([
                            'error' => true,
                            'message' => "Oops! you don't have sufficient permission"
                        ], 403);
                    }
                } else {
                    return response()->json([
                        'error' => true,
                        'message' => 'Unable to process your request due to invalid token'
                    ], 401);
                }
            } else {
                return response()->json([
                    'error' => true,
                    'message' => 'Unable to process your request due to non availability of token'
                ], 401);
            }
        } else {
            return response()->json([
                'error' => true,
                'message' => 'Unable to process your request due to non availability of token'
            ], 401);
        }
    }

    //Download Form after Photo Sign upload
    public function downloadForm($from_num)
    {
        try {
            $registerstudent = DB::table('pharmacy_register_student_final')
                ->where(['s_appl_form_num' => $from_num])
                ->leftJoin('institute_master', 'i_code', '=', 's_inst_code')
                ->select(
                    'pharmacy_register_student_final.*',
                    'institute_master.i_id',
                    'institute_master.i_name',
                    'institute_master.i_code'
                )
                ->first();

            $pdf = PDF::loadView('exports.applicationform', [
                'registerstudent' => $registerstudent,
            ]);
            return $pdf->setPaper('a4', 'portrait')
                ->setOption(['defaultFont' => 'sans-serif'])
                ->stream("applicationform_{$from_num}.pdf");
        } catch (Exception $e) {
            generateLaravelLog($e);
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function checkRedirect($user_id)
    {
        $newuser = Registerstudent::where('s_appl_form_num', $user_id)->where('is_active', 1)->first();

        if ($newuser) {
            $profile_updated = false;
            $profile_updated = (bool) $newuser->is_profile_updated;
            $redirect = [
                'profile_update' => $profile_updated,
                'registration_fees_paid' => (bool) $newuser->is_registration_payment,
                'overall_status' => getOverallStatus($newuser->s_id),
                'part1_status' => $newuser->s_part1_status

            ];

            return response()->json([
                'error' => false,
                'message' => 'Data found',
                'redirect' => $redirect
            ]);
        }
    }

    public function studentdetails($form_num)
    {

        $student = Registerstudent::where('s_appl_form_num', $form_num)
            ->leftJoin(
                'pharmacy_enrollment',
                'pharmacy_register_student_final.s_appl_form_num',
                '=',
                'pharmacy_enrollment.enrl_form_num'
            )
            ->first();

        $amount = DB::table('pharmacy_fees')
            ->where('fees_type', 'ENROLLMENT')
            ->where('anual', $student->s_part_sem)
            ->pluck('fees_amount')
            ->first();

        $studentExtraInfo = DB::table('pharmacy_student_extraInfo')->where('ei_appl_form_num', $form_num)->first();

        if (!$student) {
            return response()->json([
                'error' => true,
                'message' => 'Student not found',
            ], 404);
        }
        $year = $student->s_appl_sess_year;
        $enrl_year = substr($year, -4);

        $currentYear = date("Y");
        $filteredGrades = [];
        if ($currentYear == $enrl_year) {
            $chance = 1;
            $type = "REGULAR";
        } else {
            $type = "CASUAL";
        }

        $reviewSchedule = DB::table('pharmacy_schedule_master')
            ->where('schedule_type', 'REVIEW')
            ->whereDate('start_date', '<=', now())
            ->whereDate('end_date', '>=', now())
            ->first();
        
        $res_tbl = null;
        if($reviewSchedule){
            if($reviewSchedule->part == 'Part_I'){
                $res_tbl = '2024_pharmacy_result_pone';
            }else{
                $res_tbl = '2024_pharmacy_result_ptwo';
            }

            if($res_tbl){
                $studentResults = DB::table($res_tbl)
                ->where('reg_number', $student->s_appl_reg_no)
                ->where('exam_year', $reviewSchedule->exam_year)
                ->get();

                $is_review = false;
                $review_part_sem = null;
                $review_exam_year = null;
                if ($studentResults->isNotEmpty()) {            
                    $is_review = true;
                    $review_exam_year = isset($reviewSchedule->exam_year) ? $reviewSchedule->exam_year : null;
                    $review_part_sem  = isset($reviewSchedule->part) ? $reviewSchedule->part : null;
                }
                $is_applied = false;
                $review_receipt = false;
                if($is_review){
                    $existingRecord = DB::table('pharmacy_appl_review_apply')
                        ->where('reg_no', $student->s_appl_reg_no)
                        ->where('part_sem', $review_part_sem)
                        ->where('exam_year', $review_exam_year)
                        ->first();
                    if($existingRecord){
                        $is_applied = true;
                    }
                    if($existingRecord && $existingRecord->payment_transactions_id && $existingRecord->review_status == 2){
                        $review_receipt = true;
                    }
                }
            }else{
            }
        }
        
        $studentData = [
            's_id' => $student->s_id,
            's_uuid' => $student->s_uuid,
            's_appl_form_num' => $student->s_appl_form_num,
            's_appl_sess_year' => $student->s_appl_sess_year,
            's_part1_status' => $student->s_part1_status,
            's_part2_status' => $student->s_part2_status,
            's_appl_reg_no' => $student->s_appl_reg_no,
            'profile_update' => (bool) $student->is_profile_updated,
            's_first_name' => $student->s_first_name,
            's_middle_name' => $student->s_middle_name,
            's_last_name' => $student->s_last_name,
            's_full_name' => $student->s_candidate_name,
            's_father_name' => $student->s_father_name,
            's_mother_name' => $student->s_mother_name,
            's_dob' => $student->s_dob,
            's_aadhar_no' => $student->s_aadhar_original,
            's_phone' => $student->s_phone,
            's_email' => $student->s_email,
            's_gender' => $student->s_gender,
            's_religion' => $student->s_religion,
            's_caste' => $student->s_caste,
            'address' => $student->address,
            's_tfw' => $student->s_tfw,
            's_pwd' => $student->s_pwd,
            's_llq' => $student->s_llq,
            's_exsm' => $student->s_exsm,
            'ps' => $student->ps,
            'po' => $student->po,
            'pin' => $student->pin,
            's_remarks' => $student->s_remarks ?? null,
            's_registration_cancel' => $student->s_registration_cancel,
            'institute_code' => $student->s_inst_code,
            's_alloted_category' => $student->s_alloted_category,
            's_photo' => $student->s_photo ? URL::to("storage/{$student->s_photo}") : '',
            's_sign' => $student->s_sign ? URL::to("storage/{$student->s_sign}") : '',
            'is_married' => (bool) $student->is_married,
            'is_kanyashree' => (bool) $student->is_kanyashree,
            'role_id' => 2,
            'part_sem' => $student->s_part_sem,
            'is_registration_payment' => (bool) $student->is_registration_payment,
            'adm_type' => $student->admission_type,

            "ei_guardian_name" => $studentExtraInfo->ei_guardian_name ?? null,
            "ei_guardian_relation" => $studentExtraInfo->ei_guardian_relation ?? null,
            "ei_citizenship" => $studentExtraInfo->ei_citizenship ?? null,
            "ei_citizenship_doc" => optional($studentExtraInfo)->ei_citizenship_doc ? URL::to("storage/{$studentExtraInfo->ei_citizenship_doc}") : '',
            "ei_state" => $studentExtraInfo->ei_state ?? null,
            "ei_district" => $studentExtraInfo->ei_district ?? null,
            "ei_sub_division" => $studentExtraInfo->ei_sub_division ?? null,
            "ei_municipalty_block" => $studentExtraInfo->ei_municipalty_block ?? null,
            'ei_cast_doc' => optional($studentExtraInfo)->ei_cast_doc ? URL::to("storage/{$studentExtraInfo->ei_cast_doc}") : '',
            'ei_pc_certificate_doc' => optional($studentExtraInfo)->ei_pc_certificate_doc ? URL::to("storage/{$studentExtraInfo->ei_pc_certificate_doc}") : '',
            'ei_aadhar_doc' => optional($studentExtraInfo)->ei_aadhar_doc ? URL::to("storage/{$studentExtraInfo->ei_aadhar_doc}") : '',
            "ei_board_name" => $studentExtraInfo->ei_board_name ?? null,
            "ei_last_institute" => $studentExtraInfo->ei_last_institute ?? null,
            "ei_passing_yr" => $studentExtraInfo->ei_passing_yr ?? null,
            "ei_aggregate_marks" => $studentExtraInfo->ei_aggregate_marks ?? null,
            "ei_marks_obtained" => $studentExtraInfo->ei_marks_obtained ?? null,
            "ei_marks_percentage" => $studentExtraInfo->ei_marks_percentage ?? null,
            "ei_physics_marks" => $studentExtraInfo->ei_physics_marks ?? null,
            "ei_chemistry_marks" => $studentExtraInfo->ei_chemistry_marks ?? null,
            "ei_bio_or_math_marks" => $studentExtraInfo->ei_bio_or_math_marks ?? null,
            "ei_other_qualification" => $studentExtraInfo->ei_other_qualification ?? null,
            'ei_physics_full_marks' => $studentExtraInfo->ei_physics_full_marks ?? null,
            'ei_chemistry_full_marks' => $studentExtraInfo->ei_chemistry_full_marks ?? null,
            'ei_bio_or_math_full_marks' => $studentExtraInfo->ei_bio_or_math_full_marks ?? null,
            'type' => $type,
            //'exam_year' => $review_exam_year,
            //'applied_paper' => $student->applied_paper ?? null,
            'enroll_year' => $student->enrl_year ?? null,
            //'amount' => $amount,
            'appreance_type' => $student->enrl_type,
            //'is_review'=> $is_review,
            //'review_part_sem'=>$review_part_sem,
            //'review_exam_year'=>$review_exam_year,
            //'is_applied'=> $is_applied,
            //'review_receipt'=>$review_receipt
        ];
		
		
 
		$imagePath = "public/{$student->s_photo}";  // Full path to the image
		$valid_photo	=	true;
		 
		// Check if the file exists and is a valid image
		 
		if($student->s_photo==null) {
			$valid_photo	=	false;
		}  
		$studentData['valid_photo']	=	$valid_photo;


        return response()->json([
            'error' => false,
            'message' => 'Data found',
            'data' => $studentData,
         ]);
    }


    public function sessionList()
    {
        $years = Registerstudent::distinct()->pluck('s_appl_sess_year');

        $exam_year = $years->map(function ($year) {
            $parts = explode('-', $year);
            return $parts[1] ?? null;
        })->filter()->values();

        return response()->json([
            'years' => $years,
            'exam_year' => $exam_year
        ]);
    }

    public function instituteList(Request $request)
    {
        try {
            $istitute = Institute::select('i_code', 'i_name');
            if ($request->i_code) {
                $istitute = $istitute->where('i_code', $request->i_code);
            }
            $istitute = $istitute->get();

            return response()->json([
                'institute' => $istitute,

            ]);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function registrationList(Request $request)
    {
        try {
            $i_code = $request->i_code;
            $sess_year = $request->sess_year;
            $reg_status = $request->reg_status;

            $students = DB::table('tbl_student_master as sm')
                ->leftJoin('pharmacy_register_student_final as prsf', 'prsf.s_appl_reg_no', '=', 'sm.sm_reg_no')
                ->leftJoin('registration_certificate_issue as rci', function ($join) {
                    $join->on('rci.reg_no', '=', 'sm.sm_reg_no')
                         ->on('rci.sess_year', '=', 'sm.sm_session_year');
                })
                ->when($i_code, function ($query) use ($i_code) {
                    return $query->where('sm.sm_inst_code', $i_code);
                })
                ->where('sm.sm_is_active', 1)
                ->when($reg_status === 'ACTIVE', function ($query) {
                    return $query->where(function ($q) {
                        $q->where(function ($q1) {
                            $q1->where('sm.sm_registration_cancel', 0)
                               ->where(function ($sub) {
                                   $sub->whereBetween('sm.sm_part1_status', [1, 8])
                                       ->orWhereNull('sm.sm_part1_status')
                                       ->orWhere('sm.sm_part1_status', '');
                               });
                        })->orWhere(function ($q2) {
                            $q2->where('prsf.s_registration_cancel', 0)
                               ->where(function ($sub) {
                                   $sub->whereBetween('prsf.s_part1_status', [1, 8])
                                       ->orWhereNull('prsf.s_part1_status')
                                       ->orWhere('prsf.s_part1_status', '');
                               });
                        });
                    });
                })
                ->when($reg_status === 'CANCELLED', function ($query) {
                    return $query->where(function ($q) {
                        $q->where(function ($q1) {
                            $q1->where('sm.sm_registration_cancel', 1)
                               ->where('sm.sm_part1_status', 9);
                        })->orWhere(function ($q2) {
                            $q2->where('prsf.s_registration_cancel', 1)
                               ->where('prsf.s_part1_status', 9);
                        });
                    });
                })
                ->when(empty($reg_status), function ($query) {
                    return $query->where(function ($q) {
                        $q->where(function ($q1) {
                            $q1->where('sm.sm_registration_cancel', 0)
                               ->where(function ($sub) {
                                   $sub->whereBetween('sm.sm_part1_status', [1, 8])
                                       ->orWhereNull('sm.sm_part1_status')
                                       ->orWhere('sm.sm_part1_status', '');
                               });
                        })->orWhere(function ($q2) {
                            $q2->where('prsf.s_registration_cancel', 0)
                               ->where(function ($sub) {
                                   $sub->whereBetween('prsf.s_part1_status', [1, 8])
                                       ->orWhereNull('prsf.s_part1_status')
                                       ->orWhere('prsf.s_part1_status', '');
                               });
                        });
                    });
                })
                ->where('sm.sm_session_year', $sess_year)
                ->select(
                    'sm.sm_id as s_id',
                    'sm.sm_reg_no as s_appl_reg_no',
                    'sm.sm_appl_reg_year as s_appl_reg_year',
                    'sm.sm_full_name as s_candidate_name',
                    'sm.sm_form_no as s_appl_form_num',
                    'sm.sm_inst_code as s_inst_code',
                    'sm.sm_reg_cancel_reason as s_reg_cancel_reason',
                    'sm.sm_admission_type as admission_type',
                    'rci.reg_issued_on',
                    DB::raw('CASE WHEN sm.sm_is_registration_payment = 1 OR prsf.is_registration_payment = 1 THEN 1 ELSE 0 END as is_registration_payment')
                )
                ->orderBy('sm.sm_inst_code', 'asc')
                ->get()
                ->unique('s_appl_form_num')
                ->values();

            return response()->json([
                'status' => 'success',
                'list' => $students,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch student list: ' . $e->getMessage(),
            ], 500);
        }

    }

    public function generateRegNo(Request $request)
    {
        try {
            DB::beginTransaction();
            $form_id = $request->form_id_array;
            $students = Registerstudent::whereIn('s_appl_form_num', $form_id)->get();
            $counter = 1;
            foreach ($students as $formid) {
                if ($formid->s_appl_reg_no) {
                    return response()->json([
                        'status' => 'error',
                        'message' => "Registration number already generated for {$formid->s_appl_form_num}!",
                    ], 400);
                }

                $lastRegistration = Registerstudent::where('s_appl_sess_year', $formid->s_appl_sess_year)
                    ->whereNotNull('s_appl_reg_no')
                    ->where('is_active', 1)
                    ->orderBy('s_appl_reg_no', 'desc')
                    ->first();

                if ($lastRegistration && $lastRegistration->s_appl_reg_no) {
                    $lastNumber = substr($lastRegistration->s_appl_reg_no, -5);
                    $counter = (int) $lastNumber + 1;
                }

                $sessionParts = explode('-', $formid->s_appl_sess_year);
                $sessionCode = substr($sessionParts[0], -2) . substr($sessionParts[1], -2);
                $prefix = 'PHARM' . $sessionCode;
                $registrationId = $prefix . str_pad($counter, 5, '0', STR_PAD_LEFT);

                Registerstudent::where('s_appl_form_num', $formid->s_appl_form_num)->where('is_active', 1)->update([
                    's_appl_reg_no' => $registrationId,
                    's_appl_reg_year' => $formid->s_appl_sess_year,
                    's_part1_status' => 2,
                ]);

                auditTrail(authUserId(), "Form Number {$formid->s_appl_form_num} {$formid->s_candidate_name} Registration Number Generated Successfully.");
                // $this->sendMail(
                //     $formid->s_candidate_name,
                //     $formid->s_appl_form_num,
                //     $formid->s_email,
                //     $registrationId
                // );
                $counter++;
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Registration number(s) generated successfully!',
            ]);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'status' => 'error',
                'message' => 'Error generating registration number(s): ' . $e->getMessage(),
            ], 500);
        }




    }

    //Print Registration List
    public function printRegistrationList(Request $request)
    {
        try {
            $i_code = $request->i_code;
            $sess_year = $request->sess_year;

            $students = DB::table('tbl_student_master as sm')
                ->leftJoin('pharmacy_register_student_final as prsf', 'prsf.s_appl_reg_no', '=', 'sm.sm_reg_no')
                ->leftJoin('registration_certificate_issue as rci', function ($join) {
                    $join->on('rci.reg_no', '=', 'sm.sm_reg_no')
                         ->on('rci.sess_year', '=', 'sm.sm_session_year');
                })
                ->when($i_code, function ($query) use ($i_code) {
                    return $query->where('sm.sm_inst_code', $i_code);
                })
                ->where('sm.sm_is_active', 1)
                ->where(function ($q) {
                    $q->where(function ($q1) {
                        $q1->where('sm.sm_registration_cancel', 0)
                           ->where(function ($sub) {
                               $sub->whereBetween('sm.sm_part1_status', [1, 8])
                                   ->orWhereNull('sm.sm_part1_status')
                                   ->orWhere('sm.sm_part1_status', '');
                           });
                    })->orWhere(function ($q2) {
                        $q2->where('prsf.s_registration_cancel', 0)
                           ->where(function ($sub) {
                               $sub->whereBetween('prsf.s_part1_status', [1, 8])
                                   ->orWhereNull('prsf.s_part1_status')
                                   ->orWhere('prsf.s_part1_status', '');
                           });
                    });
                })
                ->where('sm.sm_session_year', $sess_year)
                ->select(
                    'sm.sm_id as s_id',
                    'sm.sm_reg_no as s_appl_reg_no',
                    'sm.sm_appl_reg_year as s_appl_reg_year',
                    'sm.sm_full_name as s_candidate_name',
                    'sm.sm_form_no as s_appl_form_num',
                    'sm.sm_inst_code as s_inst_code',
                    'sm.sm_reg_cancel_reason as s_reg_cancel_reason',
                    'sm.sm_admission_type as admission_type',
                    'rci.reg_issued_on',
                    DB::raw('CASE WHEN sm.sm_is_registration_payment = 1 OR prsf.is_registration_payment = 1 THEN 1 ELSE 0 END as is_registration_payment')
                )
                ->orderBy('sm.sm_inst_code', 'asc')
                ->get()
                ->unique('s_appl_form_num')
                ->values();

            return response()->json([
                'status' => 'success',
                'list' => $students,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch student list: ' . $e->getMessage(),
            ], 500);
        }

    }
    //Download Registration Certificate
    public function printRegistrationCertificate_bkp2(Request $request)
    {
        $inst_code = $request->inst_code;
        $sess_yr = $request->sess_yr;
        $reg_numbers = $request->reg_numbers;
        $st_tbl = 'pharmacy_register_student_final';
        $inst_tbl = 'institute_master';

        $certificates = [];

        try {
            foreach ($reg_numbers as $reg_no) {
                $result = DB::table($st_tbl)
                    ->select([
                        's_appl_form_num',
                        's_appl_reg_no',
                        's_first_name',
                        's_middle_name',
                        's_last_name',
                        's_photo',
                        's_sign',
                        's_inst_code',
                        'i_code',
                        'i_name',
                        's_father_name',
                        's_appl_sess_year'
                    ])
                    ->join($inst_tbl, 'i_code', '=', 's_inst_code')
                    ->where([
                        's_appl_reg_no' => $reg_no,
                        's_appl_sess_year' => $sess_yr,
                        's_inst_code' => $inst_code
                    ])
                    ->first();

                if (!$result) {
                    continue;
                }

                $certInfo = [
                    'st_form_number' => $result->s_appl_form_num,
                    'st_reg_number' => $result->s_appl_reg_no,
                    'st_session' => $result->s_appl_sess_year,
                    'st_full_name' => $result->s_first_name . ' ' . $result->s_middle_name . ' ' . $result->s_last_name,
                    'st_gur_name' => $result->s_father_name,
                    'st_institute' => $result->s_inst_code,
                    'st_institute_name' => $result->i_name,
                    'st_course' => 'PHARMACY (PHARM)',
                    'st_profile_img' => $result->s_photo,
                    'st_profile_sign' => $result->s_sign,
                ];

                $certificates[] = $certInfo;
            }

            if (empty($certificates)) {
                return back()->with('error', 'No Certificate found.');

            }

            $tempDir = is_writable(storage_path('framework/cache'))
                ? storage_path('framework/cache')
                : storage_path('framework/views');
            config(['dompdf.options.temp_dir' => $tempDir]);
            PDF::clearResolvedInstance('dompdf.wrapper');

            //dd($certificates);
            $pdf = PDF::loadView('registration-certificate', ['student' => $certificates])
                ->setPaper('a4', 'landscape');

            $fileName = 'PHARM-REG_CERTIFICATE-' . $inst_code . '-' . time() . '.pdf';
            return $pdf->stream($fileName);

        } catch (\Exception $e) {
            Log::error('Error fetching multiple reg Certificate: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
            #  return back()->with('error', 'Unable to generate Certificate.');
        }
    }

    public function printRegistrationCertificate(Request $request)
    {
        $sess_yr = $request->sess_yr;
        $reg_numbers = $request->reg_numbers;
        $issue_date = $request->issue_date; 
        $certificate_type = $request->certificate_type;

        try {
            $pg_array = '{' . implode(',', $reg_numbers) . '}';
            $db_res = DB::select(
                'SELECT public.fn_generate_registration_certificates(?, ?::varchar[], ?, ?) AS data',
                [$sess_yr, $pg_array, $issue_date, $certificate_type]
            );

            $res = json_decode($db_res[0]->data ?? '{}');

            if (!empty($res->error)) {
                $statusCode = ($certificate_type == 'duplicate' && empty($issue_date)) ? 400 : 200;
                return response()->json([
                    'error' => true,
                    'message' => $res->message ?? '',
                    'missing_reg_nos' => $res->missing_reg_nos ?? null,
                ], $statusCode);
            }

            $students = collect($res->students ?? []);

            if ($students->isEmpty()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No students found.',
                ], 404);
            }

            // Step 5: Group by institute
            $groupedByInstitute = $students->groupBy('s_inst_code');
            $savedFiles = [];
            ini_set('memory_limit', '1024M');
            ini_set('max_execution_time', 0);

            $tempDir = is_writable(storage_path('framework/cache'))
                ? storage_path('framework/cache')
                : storage_path('framework/views');
            config(['dompdf.options.temp_dir' => $tempDir]);
            PDF::clearResolvedInstance('dompdf.wrapper');

            if ($certificate_type == 'original') {
                if (!empty($issue_date)) {
                    DB::table('registration_certificate_issue')
                        ->whereIn('reg_no', $reg_numbers)
                        ->where('sess_year', $sess_yr)
                        ->where('certificate_type', 'original')
                        ->update(['reg_issued_on' => $issue_date]);
                }

                $allHtml = '';
                foreach ($groupedByInstitute as $inst_code => $studentGroup) {
                    foreach ($studentGroup as $result) {
                        $certInfo = [
                            'st_form_number' => $result->s_appl_form_num,
                            'st_reg_number' => $result->s_appl_reg_no,
                            'st_session' => $result->s_appl_sess_year,
                            'st_full_name' => trim($result->s_first_name . ' ' . $result->s_middle_name . ' ' . $result->s_last_name),
                            'st_gur_name' => $result->s_father_name,
                            'st_institute' => $result->s_inst_code,
                            'st_institute_name' => $result->i_name,
                            'st_course' => 'PHARMACY (PHARM)',
                            'st_profile_img' => $result->s_photo,
                            'st_profile_sign' => $result->s_sign,
                            'reg_issued_on' => !empty($issue_date) ? $issue_date : $result->reg_issued_on,
                            'certificate_type' => "original"
                        ];
                        $html = view('registration-certificate', ['data' => $certInfo])->render();
                        $allHtml .= $html;
                    }
                }

                // Generate and stream PDF directly in memory
                $pdf = PDF::loadHTML($allHtml)->setPaper('a4', 'portrait');
                $fileName = "PHARM-REG_CERTIFICATES-{$sess_yr}.pdf";

                return $pdf->stream($fileName);

            } elseif ($certificate_type == 'duplicate') {
                ini_set('max_execution_time', 300);

                if (!empty($issue_date)) {
                    DB::table('registration_certificate_issue')
                        ->whereIn('reg_no', $reg_numbers)
                        ->where('sess_year', $sess_yr)
                        ->where('certificate_type', 'duplicate')
                        ->update(['reg_issued_on' => $issue_date]);
                }

                $allHtml = '';
                foreach ($groupedByInstitute as $inst_code => $studentGroup) {
                    foreach ($studentGroup as $result) {
                        $certInfo = [
                            'st_form_number' => $result->s_appl_form_num,
                            'st_reg_number' => $result->s_appl_reg_no,
                            'st_session' => $result->s_appl_sess_year,
                            'st_full_name' => trim($result->s_first_name . ' ' . $result->s_middle_name . ' ' . $result->s_last_name),
                            'st_gur_name' => $result->s_father_name,
                            'st_institute' => $result->s_inst_code,
                            'st_institute_name' => $result->i_name,
                            'st_course' => 'PHARMACY (PHARM)',
                            'st_profile_img' => $result->s_photo,
                            'st_profile_sign' => $result->s_sign,
                            'reg_issued_on' => !empty($issue_date) ? $issue_date : $result->reg_issued_on,
                            'certificate_type' => "duplicate"
                        ];
                        $html = view('registration-certificate', ['data' => $certInfo])->render();
                        $allHtml .= $html;
                    }
                }

                // Generate and stream PDF directly in memory
                $pdf = PDF::loadHTML($allHtml)->setPaper('a4', 'portrait');
                $fileName = "PHARM-REG_CERTIFICATE-DUPLICATE-{$sess_yr}.pdf";

                return $pdf->stream($fileName);
            }

        } catch (\Exception $e) {
            Log::error('Error generating registration certificates: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function printRegistrationCertificateSingle(Request $request, $reg_num = null, $sess_yr = null)
    {
        try {
            $reg_num = $reg_num ?? $request->route('reg_num') ?? $request->input('reg_num');
            $sess_yr = $sess_yr ?? $request->route('sess_yr') ?? $request->input('sess_yr');
            $issue_date = $request->input('issue_date');

            $pg_array = '{' . $reg_num . '}';
            $db_res = DB::select(
                'SELECT public.fn_generate_registration_certificates(?, ?::varchar[], ?, ?) AS data',
                [$sess_yr, $pg_array, $issue_date, 'original']
            );

            $res = json_decode($db_res[0]->data ?? '{}');

            if (!empty($res->error)) {
                return response()->json([
                    'error' => true,
                    'message' => $res->message ?? '',
                    'missing_reg_nos' => $res->missing_reg_nos ?? null,
                ], 400);
            }

            $students = collect($res->students ?? []);

            if ($students->isEmpty()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No students found'
                ], 404);
            }

            if (!empty($issue_date)) {
                DB::table('registration_certificate_issue')
                    ->where('reg_no', $reg_num)
                    ->where('sess_year', $sess_yr)
                    ->where('certificate_type', 'original')
                    ->update(['reg_issued_on' => $issue_date]);
            }

            // Return JSON if Accept header does not request application/pdf
            if (!str_contains($request->header('Accept', ''), 'application/pdf')) {
                return response()->json([
                    'status' => 'success',
                    'data' => $res
                ], 200);
            }

            $groupedByInstitute = $students->groupBy('s_inst_code');
            foreach ($groupedByInstitute as $inst_code => $studentGroup) {

                foreach ($studentGroup as $result) {
                    $certificates = [
                        'st_form_number' => $result->s_appl_form_num,
                        'st_reg_number' => $result->s_appl_reg_no,
                        'st_session' => $result->s_appl_sess_year,
                        'st_full_name' => trim($result->s_first_name . ' ' . $result->s_middle_name . ' ' . $result->s_last_name),
                        'st_gur_name' => $result->s_father_name,
                        'st_institute' => $result->s_inst_code,
                        'st_institute_name' => $result->i_name,
                        'st_course' => 'PHARMACY (PHARM)',
                        'st_profile_img' => $result->s_photo,
                        'st_profile_sign' => $result->s_sign,
                        'reg_issued_on' => !empty($issue_date) ? $issue_date : $result->reg_issued_on,
                        'certificate_type' => "original"
                    ];
                }
                $tempDir = is_writable(storage_path('framework/cache'))
                    ? storage_path('framework/cache')
                    : storage_path('framework/views');
                config(['dompdf.options.temp_dir' => $tempDir]);
                PDF::clearResolvedInstance('dompdf.wrapper');

                $pdf = PDF::loadView('registration-certificate-single', [
                    'data' => $certificates
                ])->setPaper('a4', 'portrait');

                $fileName = "PHARM-REG_CERTIFICATE-{$inst_code}-{$sess_yr}.pdf";

                return $pdf->stream($fileName);
            }
        } catch (\Exception $e) {
            Log::error('Error generating certificate: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ], 500);
        }
    }

    public function printResultCertificateSingle(Request $request)
    {
        try {
            $data = array_merge([
                'serial_no' => $request->input('serial_no', 'P1/01191/11-24'),
                'part_no' => $request->input('part_no', 'PART-I'),
                'exam_date' => $request->input('exam_date', 'HELD IN NOVEMBER, 2024'),
                'st_reg_number' => $request->input('st_reg_number', 'PHARM232400007'),
                'st_roll' => $request->input('st_roll', 'PBCDAPHARM1'),
                'st_number' => $request->input('st_number', '10000008'),
                'st_profile_img' => $request->input('st_profile_img', null),
                'st_full_name' => $request->input('st_full_name', 'SANDEEPAN SAHA'),
                'st_gur_name' => $request->input('st_gur_name', 'PRANAB SAHA'),
                'st_branch' => $request->input('st_branch', 'PHARMACY'),
                'st_institute_name' => $request->input('st_institute_name', 'B.C.D.A. COLLEGE OF PHARMACY & TECHNOLOGY, CAMPUS-2'),
                'theory_subjects' => $request->input('theory_subjects', [
                    ['label' => 'PHARMACEUTICS', 'total' => '100', 'pass' => '40', 'obtained' => '49'],
                    ['label' => 'PHARMACEUTICAL CHEMISTRY', 'total' => '100', 'pass' => '40', 'obtained' => '68'],
                    ['label' => 'PHARMACOGNOSY', 'total' => '100', 'pass' => '40', 'obtained' => '54'],
                    ['label' => 'HUMAN ANATOMY & PHYSIOLOGY', 'total' => '100', 'pass' => '40', 'obtained' => '51'],
                    ['label' => 'SOCIAL PHARMACY', 'total' => '100', 'pass' => '40', 'obtained' => '64'],
                ]),
                'sessional_subjects' => $request->input('sessional_subjects', [
                    ['label' => 'PHARMACEUTICS (PRACTICAL)', 'total' => '100', 'pass' => '40', 'obtained' => '96 *'],
                    ['label' => 'PHARMACEUTICAL CHEMISTRY (PRACTICAL)', 'total' => '100', 'pass' => '40', 'obtained' => '98 *'],
                    ['label' => 'PHARMACOGNOSY (PRACTICAL)', 'total' => '100', 'pass' => '40', 'obtained' => '94 *'],
                    ['label' => 'HUMAN ANATOMY & PHYSIOLOGY (PRACTICAL)', 'total' => '100', 'pass' => '40', 'obtained' => '98 *'],
                    ['label' => 'SOCIAL PHARMACY (PRACTICAL)', 'total' => '100', 'pass' => '40', 'obtained' => '91 *'],
                ]),
                'total_marks' => $request->input('total_marks', '1000'),
                'obtained_marks' => $request->input('obtained_marks', '763'),
                'back_papers' => $request->input('back_papers', 'NIL'),
                'percentage' => $request->input('percentage', '76.3'),
                'result_status' => $request->input('result_status', 'PASS'),
                'cautionary_text' => $request->input('cautionary_text', '[*] => PASSED WITH DISTINCTION'),
                'issue_date' => $request->input('issue_date', '13th June, 2025'),
                'signature_img' => $request->input('signature_img', null),
            ], $request->all());

            $viewName = $request->input('view', 'result-certificate');

            if ($request->has('html')) {
                return view($viewName, ['data' => $data]);
            }

            $pdf = Pdf::loadView($viewName, ['data' => $data])
                ->setPaper('a4', 'portrait');

            return $pdf->stream("RESULT-CERTIFICATE-{$data['st_reg_number']}.pdf");
        } catch (\Exception $e) {
            Log::error('Error generating result certificate: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function downloadRegZip_bkp(Request $request)
        {
            $sess_yr      = $request->sess_yr;
            $inst_code      = $request->inst_code;
            try {
                if($inst_code){
                    $files = File::allFiles(public_path("storage/reg_certificates/{$sess_yr}"));
                    return Zip::create("REG-CERTIFICATE-PHARM-{$sess_yr}.zip", $files);
                }else{
                    $files = File::allFiles(public_path("storage/reg_certificates/{$sess_yr}"));
                    return Zip::create("REG-CERTIFICATE-PHARM-{$sess_yr}.zip", $files);
                }
                
                //return Zip::create("REG-CERTIFICATE-PHARM-{$sess_yr}.zip", $files);
            } catch (\Exception $e) {
                Log::error('Error generating institute-wise certificates: ' . $e->getMessage());
                return response()->json([
                    'status' => 'error',
                    'message' => $e->getMessage(),
                ], 500);
            }
    }

    
    public function downloadRegZip(Request $request)
    {
        $sess_yr   = $request->sess_yr;
        $inst_code = $request->inst_code;

        try {
            $basePath = public_path("storage/reg_certificates/{$sess_yr}");
            if (!File::exists($basePath)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Session directory not found'
                ], 404);
            }

            // ===============================
            // CASE 1: SINGLE INSTITUTE PDF
            // ===============================
            if (!empty($inst_code)) {
                $filePath = "{$basePath}/PHARM-REG_CERTIFICATE-{$inst_code}-{$sess_yr}.pdf";
                if (!File::exists($filePath)) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Certificate file not found'
                    ], 404);
                }
                return Zip::create(
                    "REG-CERTIFICATE-PHARM-{$inst_code}-{$sess_yr}.zip",
                    [$filePath]
                );
            }
            $files = File::files($basePath);

            if (empty($files)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No certificate files found'
                ], 404);
            }

            return Zip::create(
                "REG-CERTIFICATE-PHARM-{$sess_yr}.zip",
                $files
            );

        } catch (\Exception $e) {
            Log::error('Error generating registration zip: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }




    public function downloadRegReportZip(Request $request)
        {
            $sess_yr      = $request->sess_yr;
            try {
                $files = File::allFiles(public_path("storage/reg_report/{$sess_yr}"));
                return Zip::create("REG-REPORT-PHARM-{$sess_yr}.zip", $files);
            } catch (\Exception $e) {
                Log::error('Error generating registration list report: ' . $e->getMessage());
                return response()->json([
                    'status' => 'error',
                    'message' => $e->getMessage(),
                ], 500);
            }
    }
    public function getDataforsyllabus(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'session_year' => 'required|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => true, 'message' => $validator->errors()], 422);
        }

        try {
            $institute_code = $request->institute_code;
            $session_year = $request->session_year;


            $data = Registerstudent::leftJoin('pharmacy_users_master', 'pharmacy_register_student_final.s_inst_code', '=', 'pharmacy_users_master.u_inst_code')
                ->where('pharmacy_register_student_final.s_appl_sess_year', $session_year)
                ->when($institute_code, function ($query, $institute_code) {
                    return $query->where('pharmacy_register_student_final.s_inst_code', $institute_code);
                })
                ->whereNotNull('pharmacy_register_student_final.s_appl_reg_no')
                ->select(
                    DB::raw("CONCAT_WS(' ', pharmacy_register_student_final.s_first_name, pharmacy_register_student_final.s_middle_name, pharmacy_register_student_final.s_last_name) as full_name"),
                    'pharmacy_register_student_final.s_appl_form_num',
                    'pharmacy_register_student_final.s_appl_reg_no',
                    'pharmacy_register_student_final.s_inst_code',
                    'pharmacy_users_master.u_inst_name as s_inst_name',
                    'pharmacy_register_student_final.syllabus_id'
                )
                ->get();

            return response()->json([
                'error' => false,
                'data' => $data
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => 'Error fetching data: ' . $e->getMessage()
            ], 500);
        }

    }

    //Syllabus List
    public function syllabus_idList(Request $request)
    {
        try {
            $data = DB::table('pharmacy_subjects_master')
                ->select(
                    'syllabus',
                    'syllabus_id',
                    DB::raw("CONCAT(syllabus, ' (', syllabus_id, ')') as syllabus_name")
                )
                ->groupBy('syllabus', 'syllabus_id')
                ->get();

            return response()->json([
                'status' => 'success',
                'syllabusData' => $data
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error fetching data: ' . $e->getMessage()
            ], 500);
        }

    }

    //Syllabus tag with registered Students
    public function syllabusTagSubmit(Request $request)
    {

        try {
            $syllabus_id = $request->syllabus_id;
            $session_year = $request->sess_year;

            $data = Registerstudent::where('s_appl_sess_year', $session_year)
                ->whereNotNull('s_appl_reg_no')
                ->whereNull('syllabus_id')
                ->select('s_appl_form_num')
                ->get();
            if ($data->isNotEmpty()) {
                foreach ($data as $dataUpdate) {
                    Registerstudent::where('s_appl_form_num', $dataUpdate->s_appl_form_num)
                        ->update([
                            'syllabus_id' => $syllabus_id
                        ]);
                }
                return response()->json(['status' => 'success', 'message' => 'Syllabus Tagged successfully.']);
            } else {
                return response()->json([
                    'error' => true,
                    'message' => "Syllabus Already Tagged"
                ], 200);
            }
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error fetching data: ' . $e->getMessage()
            ], 500);
        }

    }

    //Subject List for elective selection
    public function subjectList(Request $request)
    {
        try {
            $session = $request->session_year;
            $semester = $request->part_sem;
            $institute = $request->inst_code;

            $avlData = Registerstudent::select('s_appl_form_num', 'part_I_elective')
                ->where('s_appl_sess_year', $session)
                ->where('is_active', 1)
                ->whereNotNull('s_appl_reg_no')
                ->whereNotNull('syllabus_id')
                ->where('s_part_sem', $semester)
                ->where('s_inst_code', $institute)
                ->get();
            if ($avlData) {
                $paperList = Subject::where('semester', $semester)
                    ->where('is_active', 1)
                    ->orderBy('subject_sn', 'asc')
                    ->get();

                $electiveList = Elective::where('elect_part_sem', $semester)
                    ->where('elect_session_year', $session)
                    ->where('elect_inst_code', $institute)
                    ->get();
                $electiveSet = false;
                $electPapers = [];
                $output = [];
                if ($electiveList->count() > 0) {
                    $electiveSet = true;
                    $electPapers = $electiveList->pluck('elect_paper');
                    $output = explode(',', $electPapers[0]);
                }

                return response()->json([
                    'status' => 'success',
                    'data' => $paperList,
                    'electiveSet' => $electiveSet,
                    'electPapers' => $output,
                ]);
            } else {
                return response()->json([
                    'error' => true,
                    'message' => "No data available or Syllabus not tagged till now."
                ], 200);
            }
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error fetching data: ' . $e->getMessage()
            ], 500);
        }
    }

    //Submit Elective Paper
    public function submitElectivePaper(Request $request)
    {
        try {
            $session = $request->session_year;
            $semester = $request->part_sem;
            $institute = $request->inst_code;
            $electives = $request->subject_ids;
            $is_updated = false;
            DB::beginTransaction();
            Registerstudent::where('s_appl_sess_year', $session)
                ->where('s_part_sem', $semester)
                ->where('s_inst_code', $institute)
                ->update([
                    'part_I_elective' => is_array($electives) ? implode(',', $electives) : $electives
                ]);
            Elective::updateOrCreate([
                'elect_session_year' => $session,
                'elect_inst_code' => $institute,
                'elect_part_sem' => $semester,

            ], [
                'elect_paper' => is_array($electives) ? implode(',', $electives) : $electives
            ]);
            $is_updated = true;
            DB::commit();
            if ($is_updated) {
                return response()->json(['status' => 'success', 'message' => 'Elective Paper saved successfully.']);
            } else {
                return response()->json(['status' => 'error', 'message' => 'Something went wrong.']);
            }
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Error fetching data: ' . $e->getMessage()
            ], 500);
        }

    }

    public function studentRegEligible(Request $request)
    {
        if ($request->header('token')) {
            $now = date('Y-m-d H:i:s');
            $token_check = Token::where('t_token', '=', $request->header('token'))->where('t_expired_on', '>=', $now)->first();
            if ($token_check) {
                $user_id = $token_check->t_user_id;

                $user_data = User::select('u_id', 'u_ref', 'u_role_id', 'u_username')->where('u_id', $user_id)->first();

                $role_url_access_id = DB::table('pharmacy_auth_roles_permissions')->where('rp_role_id', $user_data->u_role_id)->pluck('rp_url_id');
                //dd($role_url_access_id);


                if (sizeof($role_url_access_id) > 0) {
                    $urls = DB::table('pharmacy_auth_urls')->where('url_visible', 1)->whereIn('url_id', $role_url_access_id)->get()->toArray();
                    $url_data = array_column($urls, 'url_name');

                    if (in_array('student/eligible-for-registration', $url_data)) {
                        DB::beginTransaction();

                        try {
                            $formId = $request->form_id;
                            //$s_inst_code = $request->inst_code;
                            $status = $request->status;
                            $remarks = $request->remarks;

                            if ($status == 1) {
                                $student = Registerstudent::where('s_appl_form_num', $formId)->where('is_profile_updated', 1)->first();
                                
                                if (!$student) {
                                    return response()->json([
                                        'error' => true,
                                        'message' => 'Student not found'
                                    ], 404);
                                }
                                
                                $update_data = [];
                                $message = '';
                                $update_data = [
                                    's_part1_status' => 1,
                                    's_remarks' => 'approved'

                                ];
                                $message = 'Student ' . $formId . ' eligable for registration';
                            } else {
                                $update_data = [
                                    's_part1_status' => 9,
                                    's_remarks' => $remarks
                                ];
                                $message = 'Student ' . $formId . ' Not eligable for registration';
                            }
                            //dd($update_data);
                            Registerstudent::where('s_appl_form_num', $formId)->update($update_data);

                            DB::commit();

                            auditTrail(authUserId(), "{$message}");
                            return response()->json([
                                'error' => false,
                                'message' => $message,
                            ], 200);
                        } catch (\Exception $e) {
                            DB::rollback();
                            #  auditTrail(authUserId(), "{$formId} Error eligible status updating");
                            return response()->json([
                                'status' => 'error',
                                'message' => 'Error eligible status updating: ' . $e->getMessage()
                            ], 500);
                        }
                    } else {
                        return response()->json([
                            'error' => true,
                            'message' => "Oops! you don't have sufficient permission"
                        ], 403);
                    }
                } else {
                    return response()->json([
                        'error' => true,
                        'message' => 'Unable to process your request due to invalid token'
                    ], 401);
                }
            } else {
                return response()->json([
                    'error' => true,
                    'message' => 'Unable to process your request due to non availability of token'
                ], 401);
            }
        } else {
            return response()->json([
                'error' => true,
                'message' => 'Unable to process your request due to non availability of token'
            ], 401);
        }
    }

    private function sendMail($name, $form_num, $email, $reg_no)
    {
        try {

            Mail::to($email)->send(new StudentMail($name, $form_num, $email, $reg_no));
            auditTrail($form_num, $reg_no . ' - Email sent! Registration number generate');
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

    public function studentRegEligibleList(Request $request)
    {
        try {
            $i_code = $request->i_code;
            $sess_year = $request->sess_year;


            $students = $students = Registerstudent::when(!empty($i_code), function ($query) use ($i_code) {
                return $query->where('s_inst_code', $i_code);
            })

                ->where('is_registration_payment', 1)
                ->where('s_appl_sess_year', $sess_year)
                ->where('is_profile_updated', 1)
                ->where('is_active', 1)
                ->select('s_id', 's_appl_reg_no', 's_appl_reg_year', 's_candidate_name', 's_appl_form_num', 's_inst_code', 'admission_type', 's_part1_status', 's_part2_status')
                ->get();

            if ($students->isEmpty()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No eligible students found or Registration IDs already generated.',
                ], 409);
            }

            return response()->json([
                'status' => 'success',
                'list' => $students,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch student list: ' . $e->getMessage(),
            ], 500);
        }
    }

    //Registration Cancelled
    public function registrationCancel(Request $request)
    {
        DB::beginTransaction();
        try {
            $form_no = $request->form_no;
            $reg_no = $request->reg_no;
            $remarks = $request->remarks;

            $student = Registerstudent::where('s_appl_form_num', $form_no)
                ->where('s_appl_reg_no', $reg_no)
                ->where('is_active', 1)->first();
            if (!$student) {
                return response()->json([
                    'error' => true,
                    'message' => 'Student not found'
                ], 404);
            }
            $update_data = [];
            $message = '';
            $update_data = [
                's_part1_status' => 9,
                's_registration_cancel' => 1,
                's_reg_cancel_reason' => $remarks

            ];
            $message = 'Student Form no. ' . $form_no . ' registration is cancelled';

            Registerstudent::where('s_appl_form_num', $form_no)
                ->where('s_appl_reg_no', $reg_no)->update($update_data);

            DB::commit();

            auditTrail(authUserId(), "{$message}");
            return response()->json([
                'error' => false,
                'message' => $message,
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Error eligible status updating: ' . $e->getMessage()
            ], 500);
        }

    }

    public function regReportList(Request $request)
    {
        try {
            $inst_code = $request->inst_code;
            $sess_yr = $request->sess_yr;

            $students = DB::table('pharmacy_register_student_final')
                        ->select([
                            's_appl_reg_no',
                            's_inst_code',
                            DB::raw("CONCAT(
                                COALESCE(s_first_name, ''), 
                                ' ', 
                                COALESCE(s_middle_name, ''), 
                                ' ', 
                                COALESCE(s_last_name, '')
                            ) as full_name"),
                            's_father_name'
                        ])
                        ->when(!empty($inst_code), function ($query) use ($inst_code) {
                            return $query->where('s_inst_code', $inst_code);
                        })
                        ->where('s_appl_sess_year', $sess_yr)
                        ->whereNotNull('s_appl_reg_no')
                        ->get();

            return response()->json([
                'status' => 'success',
                'count' => $students->count(),
                'regList' => $students,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error fetching student list: ' . $e->getMessage()
            ], 500);
        }
    }

    public function regReportDownload(Request $request)
    {
        try {
            $inst_code = $request->inst_codes;
            $sess_yr = $request->sess_yr;
            $inst_tbl = 'institute_master';

            $students = DB::table('pharmacy_register_student_final')
                        ->select([
                            's_appl_reg_no',
                            's_inst_code',
                            'i_code',
                            'i_name',
                            DB::raw("CONCAT(
                                COALESCE(s_first_name, ''), 
                                ' ', 
                                COALESCE(s_middle_name, ''), 
                                ' ', 
                                COALESCE(s_last_name, '')
                            ) as full_name"),
                            's_father_name'
                        ])
                        ->join($inst_tbl, 'i_code', '=', 's_inst_code')
                        ->whereIn('s_inst_code', $inst_code)
                        ->where('s_appl_sess_year', $sess_yr)
                        ->whereNotNull('s_appl_reg_no')
                        ->get();
                        if ($students->isEmpty()) {
                            return back()->with('error', 'No students found.');
                        }
                        // Group by institute
                        $groupedByInstitute = $students->groupBy('s_inst_code');
                        $savedFiles = [];
                        ini_set('memory_limit', '1024M');
                        ini_set('max_execution_time', 300);
                        foreach ($groupedByInstitute as $inst_code => $studentGroup) {
                            $firstStudent = $studentGroup->first(); // Laravel Collection method

                            $institute = [
                                'i_code' => $firstStudent->i_code ?? $inst_code,
                                'i_name' => $firstStudent->i_name ?? 'Unknown Institute'
                            ];
                                $pdf = PDF::loadView('registration-list', ['count' => $studentGroup->count(), 
                                                        'students' => $studentGroup,
                                                        'sess_yr'=>$sess_yr,
                                                        'institute'=>$institute])
                                                    ->setPaper('a4', 'portrait');

                                $fileName = 'PHARM-REG_LIST-' . $inst_code . '-' . $sess_yr . '.pdf';
                                $filePath = storage_path('app/public/reg_report/' . $sess_yr . '/' . $fileName);

                                // Ensure directory exists
                                if (!file_exists(dirname($filePath))) {
                                    mkdir(dirname($filePath), 0777, true);
                                }

                                // Save file
                                $pdf->save($filePath);
                                unset($pdf);
                                gc_collect_cycles();
                                $savedFiles[] = $filePath;
                            }
                            return response()->json([
                                'status' => 'success',
                                'message' => 'Registration Report Generated Sucessfully',
                            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error fetching student list: ' . $e->getMessage()
            ], 500);
        }
    }


}
