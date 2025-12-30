<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessUserCsv;
use App\Models\Import;
use Illuminate\Http\Request;

class ImportController extends Controller
{
    /**
     * Upload CSV and start processing
     */
    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        // Store file under storage/app/uploads
        $path = $request->file('file')->store('uploads');

        // Create import record
        $import = Import::create([
            'user_id'  => $request->user()->id ?? null,
            'filename' => $path,
            'status'   => 'pending',
            'total'    => 0,
            'success_count' => 0,
            'failed_count'  => 0,
            'errors'   => null,
            'batch_id' => null,
        ]);

        // Dispatch job
        ProcessUserCsv::dispatch($import->id, $path);

        return response()->json([
            'message'   => 'CSV upload successful. Import started.',
            'import_id' => $import->id
        ], 201);
    }


    /**
     * Check import progress/status
     */
    public function status($id)
    {
        $import = Import::findOrFail($id);

        return response()->json([
            'status'        => $import->status,
            'total'         => $import->total,
            'success_count' => $import->success_count,
            'failed_count'  => $import->failed_count,
            'errors'        => $import->errors,
            'batch_id'      => $import->batch_id,
        ]);
    }


    /**
     * List all imports
     */
    public function index(Request $request)
    {
        // If you have roles (e.g. Spatie Package)
        if (method_exists($request->user(), 'hasRole') && $request->user()->hasRole('admin')) {
            return Import::latest()->get();
        }

        // Else: only show user's imports
        return Import::where('user_id', $request->user()->id)
                     ->latest()
                     ->get();
    }
}
