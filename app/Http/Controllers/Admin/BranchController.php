<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Support\PublicUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(): View
    {
        $branches = Branch::orderBy('sort_order')->get();

        return view('admin.branches.index', compact('branches'));
    }

    public function create(): View
    {
        return view('admin.branches.form', ['branch' => new Branch]);
    }

    public function store(Request $request): RedirectResponse
    {
        Branch::create($this->validated($request));

        return redirect()->route('admin.branches.index')->with('success', 'ব্রাঞ্চ যোগ হয়েছে।');
    }

    public function edit(Branch $branch): View
    {
        return view('admin.branches.form', compact('branch'));
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        $data = $this->validated($request, $branch);
        $branch->update($data);

        return redirect()->route('admin.branches.index')->with('success', 'ব্রাঞ্চ আপডেট হয়েছে।');
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        PublicUpload::delete($branch->image);
        $branch->delete();

        return back()->with('success', 'ব্রাঞ্চ মুছে ফেলা হয়েছে।');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Branch $branch = null): array
    {
        $data = $request->validate([
            'name_bn' => 'required|string|max:120',
            'name_en' => 'required|string|max:120',
            'address' => 'required|string',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:120',
            'image' => 'nullable|string|max:500',
            'map_url' => 'nullable|url|max:2048',
            'image_file' => ['nullable', 'image', 'max:4096'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) $request->input('sort_order', 0);

        if ($request->hasFile('image_file')) {
            if ($branch?->image) {
                PublicUpload::delete($branch->image);
            }
            $data['image'] = PublicUpload::store($request->file('image_file'), 'branches', ['jpg', 'jpeg', 'png', 'webp', 'gif']);
        }

        return $data;
    }
}
