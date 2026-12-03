<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use DB;
use Illuminate\Support\Facades\Validator;
class GradeController extends Controller
{
    public function index()
    {
        $listing = DB::table('grade')
            ->when(request('search'), function ($query) {
                $search = request('search');

                $query->where(function ($q) use ($search) {
                    $q->where('grade_name', 'like', "%{$search}%")
                      ->orWhere('gradetype', 'like', "%{$search}%")
                      ->orWhere('gradedesc', 'like', "%{$search}%");
                });
            })
            ->orderBy(
                in_array(request('sort_by'), [
                    'id', 'grade_name', 'gradetype', 'created_at'
                ]) ? request('sort_by') : 'id',
                request('sort_order') === 'asc' ? 'asc' : 'desc'
            )
            ->paginate(10)
            ->withQueryString();

        return view('admin.grades.index', compact('listing'));
    }

    public function view($id)
    {
        $grade = DB::table('grade')
            ->where('id', $id)
            ->first();

        if (!$grade) {
            return redirect()
                ->route('grades')
                ->with('error', 'Grade not found.');
        }

        return view('admin.grades.view', compact('grade'));
    }

    public function destroy($id)
    {
        $grade = DB::table('grade')
            ->where('id', $id)
            ->first();

        if (!$grade) {
            return redirect()
                ->route('grades')
                ->with('error', 'Grade not found.');
        }

        DB::table('grade')
            ->where('id', $id)
            ->delete();

        return redirect()
            ->route('grades')
            ->with('success', 'Grade deleted successfully.');
    }

    public function addWithSpecs(Request $request, $gradeid = null)
    {
        // Support both route parameter and query parameter
        $gradeid = $gradeid ?? $request->query('id');

        // Fetch grade for Edit
        $grade = null;

        if ($gradeid) {

            $grade = DB::table('grade')
                ->where('id', $gradeid)
                ->first();

            if (!$grade) {
                return redirect()->route('grades')
                    ->with('error', 'Grade not found.');
            }
        }

        // GET: Show Add/Edit Form
        if ($request->isMethod('get')) {

            return view('admin.grades.add_with_specs', compact('grade'));
        }

        if ($request->expectsJson()) {
            $validated = $request->validate([
                'grade_name' => ['required', 'string', 'max:255'],
            ]);

            $gradeId = DB::table('grade')->insertGetId([
                'grade_name' => $validated['grade_name'],
                'gradetype' => 0,
            ]);

            return response()->json([
                'id' => $gradeId,
                'text' => $validated['grade_name'],
            ], 201);
        }

        // POST: Validation
        $validator = Validator::make($request->all(), [
            'grade_name' => 'required|string|max:255',
            'gradetype' => 'required|in:0,1',
            'gradedescription' => 'nullable|in:yes,no',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Prepare form data
        $data = $request->except([
            '_token',
            'doAction',
            'submt_btn'
        ]);

        // Checkbox values
        $data['spark_test'] = $request->has('spark_test') ? 1 : 0;
        $data['ultrasonic_test'] = $request->has('ultrasonic_test') ? 1 : 0;
        $data['anti_mixup_test'] = $request->has('anti_mixup_test') ? 1 : 0;

        // Map description field
        $data['gradedesc'] = $request->input('gradedescription');

        unset($data['gradedescription']);

        if ($gradeid) {

            // UPDATE
            $data['updated_at'] = now();

            DB::table('grade')->where('id', $gradeid)->update($data);

            $message = 'Grade updated successfully.';

        } else {

            // INSERT
            $data['created_at'] = now();

            DB::table('grade')->insert($data);

            $message = 'Grade added successfully.';
        }

        return redirect()->route('grades')->with('success', $message);
    }
}
