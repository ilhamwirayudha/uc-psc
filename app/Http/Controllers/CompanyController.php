<?php

namespace App\Http\Controllers;

use App\Models\BookingCandidate;
use App\Models\Client;
use App\Models\ClientForm;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CompanyController extends Controller
{
    private function ensureStaffOrAdmin(): void
    {
        $user = auth()->user();
        if (!$user || $user->isPsikolog()) {
            abort(403, 'Akses ditolak. Hanya Admin dan Staf yang dapat mengelola Daftar Perusahaan.');
        }
    }

    private function validationRules(?int $ignoreId = null): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('companies', 'name')->ignore($ignoreId),
            ],
            'category' => 'required|in:umum,kerja_sama',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:50',
            'address' => 'required|string',
            'nib' => 'nullable|string|max:50',
            'npwp' => 'nullable|string|max:50',
            'pic_name' => 'required|string|max:255',
            'pic_phone' => 'nullable|string|max:50',
            'pic_email' => 'required|email|max:255',
        ];
    }

    private function validationMessages(): array
    {
        return [
            'name.required' => 'Nama perusahaan wajib diisi.',
            'name.unique' => 'Nama perusahaan sudah terdaftar di Daftar Perusahaan.',
            'category.required' => 'Kategori perusahaan wajib dipilih.',
            'category.in' => 'Kategori perusahaan harus Umum atau Kerja Sama.',
            'email.required' => 'Email perusahaan wajib diisi.',
            'email.email' => 'Format email perusahaan tidak valid.',
            'phone.required' => 'No. telepon perusahaan wajib diisi.',
            'address.required' => 'Alamat perusahaan wajib diisi.',
            'pic_name.required' => 'Nama PIC perusahaan wajib diisi.',
            'pic_email.required' => 'Email PIC wajib diisi.',
            'pic_email.email' => 'Format email PIC tidak valid.',
        ];
    }

    public function index(Request $request)
    {
        $this->ensureStaffOrAdmin();

        $query = Company::query()
            ->withCount([
                'bookings as psychotest_count' => fn ($q) => $q->where('kategori', 'psikotes'),
                'bookingCandidates as candidates_count',
            ]);

        if ($request->filled('search')) {
            $s = trim((string) $request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%")
                    ->orWhere('nib', 'like', "%{$s}%")
                    ->orWhere('npwp', 'like', "%{$s}%")
                    ->orWhere('address', 'like', "%{$s}%")
                    ->orWhere('pic_name', 'like', "%{$s}%")
                    ->orWhere('pic_phone', 'like', "%{$s}%")
                    ->orWhere('pic_email', 'like', "%{$s}%");
            });
        }

        if ($request->filled('category') && in_array($request->category, ['umum', 'kerja_sama'], true)) {
            $query->where('category', $request->category);
        }

        $sort = $request->get('sort');
        $direction = $request->get('direction', 'desc');
        if (!in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'desc';
        }

        if (empty($sort)) {
            $query->orderBy('created_at', 'desc')->orderBy('id', 'desc');
        } elseif (in_array($sort, ['id', 'name', 'category', 'email', 'phone', 'pic_name', 'pic_phone', 'pic_email', 'created_at', 'psychotest_count', 'candidates_count'], true)) {
            $query->orderBy($sort, $direction);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $companies = $query->get();

        return view('companies.company-list-table', compact('companies', 'sort', 'direction'));
    }

    public function store(Request $request)
    {
        $this->ensureStaffOrAdmin();

        $validated = $request->validate($this->validationRules(), $this->validationMessages());

        $company = Company::create([
            'name' => trim($validated['name']),
            'category' => $validated['category'],
            'email' => strtolower(trim($validated['email'])),
            'phone' => trim($validated['phone']),
            'address' => trim($validated['address']),
            'nib' => filled($validated['nib'] ?? null) ? trim($validated['nib']) : null,
            'npwp' => filled($validated['npwp'] ?? null) ? trim($validated['npwp']) : null,
            'pic_name' => trim($validated['pic_name']),
            'pic_phone' => filled($validated['pic_phone'] ?? null) ? trim($validated['pic_phone']) : null,
            'pic_email' => strtolower(trim($validated['pic_email'])),
            'is_active' => true,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Perusahaan baru berhasil ditambahkan.',
                'company' => [
                    'id' => $company->id,
                    'name' => $company->name,
                    'category' => $company->category,
                    'category_label' => $company->category_label,
                    'email' => $company->email,
                    'phone' => $company->phone,
                    'address' => $company->address,
                    'nib' => $company->nib,
                    'npwp' => $company->npwp,
                    'pic_name' => $company->pic_name,
                    'pic_phone' => $company->pic_phone,
                    'pic_email' => $company->pic_email,
                ],
            ], 201);
        }

        return redirect()
            ->route('companies.show', $company)
            ->with('success', 'Perusahaan "' . $company->name . '" berhasil ditambahkan.');
    }

    public function show(Company $company)
    {
        $this->ensureStaffOrAdmin();

        $bookings = $company->bookings()
            ->where('kategori', 'psikotes')
            ->with(['candidates.client', 'serviceItems', 'assignees.user'])
            ->orderByDesc('tanggal_dijadwalkan')
            ->orderByDesc('id')
            ->get();

        $candidates = BookingCandidate::query()
            ->with(['client', 'booking', 'clientForm'])
            ->whereHas('booking', fn ($q) => $q->where('company_id', $company->id))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('companies.company-detail', compact('company', 'bookings', 'candidates'));
    }

    public function update(Request $request, Company $company)
    {
        $this->ensureStaffOrAdmin();

        $section = $request->input('_section');
        $allRules = $this->validationRules($company->id);
        $messages = $this->validationMessages();

        if ($section === 'profil') {
            $profileKeys = ['name', 'category', 'email', 'phone', 'address', 'nib', 'npwp'];
            $validated = $request->validate(
                array_intersect_key($allRules, array_flip($profileKeys)),
                $messages
            );

            $oldName = $company->name;
            $newName = trim($validated['name']);

            DB::transaction(function () use ($company, $validated, $oldName, $newName) {
                $company->update([
                    'name' => $newName,
                    'category' => $validated['category'],
                    'email' => strtolower(trim($validated['email'])),
                    'phone' => trim($validated['phone']),
                    'address' => trim($validated['address']),
                    'nib' => filled($validated['nib'] ?? null) ? trim($validated['nib']) : null,
                    'npwp' => filled($validated['npwp'] ?? null) ? trim($validated['npwp']) : null,
                ]);

                if ($oldName !== $newName) {
                    Client::where('company_name', $oldName)->update(['company_name' => $newName]);
                    ClientForm::where('company_name', $oldName)->update(['company_name' => $newName]);
                }
            });

            return redirect()
                ->route('companies.show', ['company' => $company, 'tab' => 'profil'])
                ->with('success', 'Profil perusahaan "' . $company->name . '" berhasil diperbarui.');
        }

        if ($section === 'pic') {
            $picKeys = ['pic_name', 'pic_phone', 'pic_email'];
            $validated = $request->validate(
                array_intersect_key($allRules, array_flip($picKeys)),
                $messages
            );

            $company->update([
                'pic_name' => trim($validated['pic_name']),
                'pic_phone' => filled($validated['pic_phone'] ?? null) ? trim($validated['pic_phone']) : null,
                'pic_email' => strtolower(trim($validated['pic_email'])),
            ]);

            return redirect()
                ->route('companies.show', ['company' => $company, 'tab' => 'pic'])
                ->with('success', 'Data PIC perusahaan "' . $company->name . '" berhasil diperbarui.');
        }

        $validated = $request->validate($allRules, $messages);
        $oldName = $company->name;
        $newName = trim($validated['name']);

        DB::transaction(function () use ($company, $validated, $oldName, $newName) {
            $company->update([
                'name' => $newName,
                'category' => $validated['category'],
                'email' => strtolower(trim($validated['email'])),
                'phone' => trim($validated['phone']),
                'address' => trim($validated['address']),
                'nib' => filled($validated['nib'] ?? null) ? trim($validated['nib']) : null,
                'npwp' => filled($validated['npwp'] ?? null) ? trim($validated['npwp']) : null,
                'pic_name' => trim($validated['pic_name']),
                'pic_phone' => filled($validated['pic_phone'] ?? null) ? trim($validated['pic_phone']) : null,
                'pic_email' => strtolower(trim($validated['pic_email'])),
            ]);

            if ($oldName !== $newName) {
                Client::where('company_name', $oldName)->update(['company_name' => $newName]);
                ClientForm::where('company_name', $oldName)->update(['company_name' => $newName]);
            }
        });

        return redirect()
            ->route('companies.show', ['company' => $company, 'tab' => 'profil'])
            ->with('success', 'Data perusahaan "' . $company->name . '" berhasil diperbarui.');
    }

    public function destroy(Request $request, Company $company)
    {
        if (!auth()->user() || !auth()->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat menghapus data perusahaan.');
        }

        if ($company->bookings()->exists()) {
            return back()->with('error', 'Perusahaan tidak dapat dihapus karena sudah memiliki riwayat layanan psikotes.');
        }

        $request->validate([
            'audit_reason' => 'required|string|min:5|max:500',
        ], [
            'audit_reason.required' => 'Alasan penghapusan perusahaan wajib diisi minimal 5 karakter untuk pencatatan audit.',
            'audit_reason.min' => 'Alasan penghapusan perusahaan minimal 5 karakter.',
        ]);

        $name = $company->name;
        $company->delete();

        return redirect()
            ->route('companies.index')
            ->with('success', 'Perusahaan "' . $name . '" berhasil dihapus.');
    }
}
